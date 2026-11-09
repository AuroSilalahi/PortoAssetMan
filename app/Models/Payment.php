<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One invoice per rental contract.
 *
 * Billing rules
 *  - Billing date  = the rental's start_date.
 *  - Grace period  = Weekly 3 / Monthly 7 / Yearly 30 days after the billing date.
 *  - Penalty       = 1% of the rental price for every day late, capped at 35% of the price.
 *  - Late days     = days after the last grace day (the last grace day itself is still free).
 *  - Payments are applied to the price first, then to the penalty.
 *  - The penalty stops growing on the day the price is fully covered.
 *  - All amounts are whole rupiah.
 *
 * Columns invoice_amount / paid_amount / penalty / total_payment / remaining_amount / status
 * are a cached result of those rules. total_payment means "total due" = price + penalty.
 */
class Payment extends Model
{
    use HasFactory;

    protected $table = 't_pembayaran';

    public const PENALTY_PERCENT_PER_DAY = 1;

    public const PENALTY_CAP_PERCENT = 35;

    public const GRACE_DAYS = [
        'Weekly' => 3,
        'Monthly' => 7,
        'Yearly' => 30,
    ];

    /** When true, a tenant who still owes money cannot be given a new rental contract. */
    public const BLOCK_NEW_RENTAL_WITH_ARREARS = true;

    protected $fillable = [
        'rental_id',
        'invoice_number',
        'due_date',
        'payment_date',
        'principal_settled_on',
        'invoice_amount',
        'paid_amount',
        'penalty',
        'total_payment',
        'remaining_amount',
        'payment_method',
        'payment_proof',
        'status',
    ];

    protected $casts = [
        'due_date' => 'date',
        'payment_date' => 'date',
        'principal_settled_on' => 'date',
        'invoice_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'penalty' => 'decimal:2',
        'total_payment' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
    ];

    // ─────────────────────────────────────────────────────────────────────
    // Relations and scopes
    // ─────────────────────────────────────────────────────────────────────

    public function rental()
    {
        return $this->belongsTo(Rental::class);
    }

    public function transactions()
    {
        return $this->hasMany(PaymentTransaction::class, 'payment_id')
            ->orderBy('paid_on')
            ->orderBy('id');
    }

    public function scopeVisibleTo($query, User $user)
    {
        if (! $user->isStaff()) {
            return $query;
        }

        if (! $user->wilayah_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('rental.asset', function ($assetQuery) use ($user) {
            $assetQuery->where('wilayah_id', $user->wilayah_id);
        });
    }

    // ─────────────────────────────────────────────────────────────────────
    // Penalty rules
    // ─────────────────────────────────────────────────────────────────────

    public static function graceDaysFor(?string $billingCycle): int
    {
        return self::GRACE_DAYS[$billingCycle] ?? 0;
    }

    /** The last day the tenant can pay without a penalty. */
    public function graceEndsOn(): ?Carbon
    {
        $rental = $this->relationLoaded('rental') ? $this->getRelation('rental') : $this->rental;

        if ($rental && $rental->start_date) {
            return Carbon::parse($rental->start_date)
                ->startOfDay()
                ->addDays(self::graceDaysFor($rental->billing_cycle));
        }

        return $this->due_date ? Carbon::parse($this->due_date)->startOfDay() : null;
    }

    public function lateDays(Carbon $asOf): int
    {
        $graceEnd = $this->graceEndsOn();

        if (! $graceEnd) {
            return 0;
        }

        return max((int) $graceEnd->diffInDays($asOf->copy()->startOfDay(), false), 0);
    }

    public function penaltyAsOf(Carbon $date): int
    {
        $percent = min(
            $this->lateDays($date) * self::PENALTY_PERCENT_PER_DAY,
            self::PENALTY_CAP_PERCENT
        );

        return (int) round(round((float) $this->invoice_amount) * $percent / 100);
    }

    /**
     * What the tenant owes if they pay on $asOf. This is the single source of truth:
     * the popup, the save and the nightly job all use it.
     *
     * @return array<string, mixed>
     */
    public function quote(Carbon $asOf): array
    {
        $asOf = $asOf->copy()->startOfDay();

        $price = (int) round((float) $this->invoice_amount);
        $paid = (int) round((float) $this->paid_amount);
        $settledOn = $this->principal_settled_on
            ? Carbon::parse($this->principal_settled_on)->startOfDay()
            : null;

        // Once the price is covered, the penalty is frozen at the day that happened.
        $frozen = $paid >= $price;

        if ($frozen) {
            $penalty = $settledOn ? $this->penaltyAsOf($settledOn) : (int) round((float) $this->penalty);
            $lateDays = $settledOn ? $this->lateDays($settledOn) : 0;
        } else {
            $penalty = $this->penaltyAsOf($asOf);
            $lateDays = $this->lateDays($asOf);
        }

        $totalDue = $price + $penalty;

        return [
            'as_of' => $asOf->toDateString(),
            'grace_ends_on' => $this->graceEndsOn()?->toDateString(),
            'late_days' => $lateDays,
            'penalty' => $penalty,
            'penalty_capped' => $lateDays * self::PENALTY_PERCENT_PER_DAY >= self::PENALTY_CAP_PERCENT,
            'penalty_frozen' => $frozen,
            'invoice_amount' => $price,
            'total_due' => $totalDue,
            'paid' => $paid,
            'remaining' => max($totalDue - $paid, 0),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Status
    // ─────────────────────────────────────────────────────────────────────

    public static function syncStatuses(): void
    {
        self::query()
            ->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])
            ->with('rental')
            ->eachById(function (self $payment): void {
                $payment->refreshOverdueStatus();
            });
    }

    public function refreshOverdueStatus(bool $persist = true): void
    {
        if (! $this->relationLoaded('rental') && ! $this->rental_id) {
            return;
        }

        $rental = $this->relationLoaded('rental') ? $this->getRelation('rental') : $this->rental;

        if (! $rental) {
            return;
        }

        $today = Carbon::today();
        $quote = $this->quote($today);

        if ($quote['remaining'] <= 0) {
            $status = 'Paid';
        } elseif ($this->lateDays($today) > 0) {
            $status = 'Overdue';
        } else {
            $status = $quote['paid'] > 0 ? 'Partial' : 'Unpaid';
        }

        $this->penalty = $quote['penalty'];
        $this->total_payment = $quote['total_due'];
        $this->remaining_amount = $quote['remaining'];
        $this->status = $status;

        if ($persist) {
            $this->save();
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    // Recording money
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Record money received on $paidOn. The penalty is calculated as of that date,
     * so a payment entered late but made on time is not penalised.
     * Throws a ValidationException (on the given field names) when the entry is not allowed.
     */
    public function recordPayment(
        float $amount,
        Carbon $paidOn,
        ?string $method = null,
        ?string $proofPath = null,
        ?int $receivedBy = null,
        ?string $note = null,
        string $amountField = 'amount',
        string $dateField = 'paid_on',
    ): PaymentTransaction {
        $transaction = DB::transaction(function () use (
            $amount, $paidOn, $method, $proofPath, $receivedBy, $note, $amountField, $dateField
        ) {
            // Lock the row so two people recording at the same moment cannot overwrite each other.
            $payment = self::query()->with('rental')->lockForUpdate()->findOrFail($this->getKey());

            $paidOn = $paidOn->copy()->startOfDay();
            $amount = (int) round($amount);

            if ($amount <= 0) {
                throw ValidationException::withMessages([$amountField => 'The payment amount must be greater than zero.']);
            }

            if ($paidOn->gt(Carbon::today())) {
                throw ValidationException::withMessages([$dateField => 'The payment date cannot be in the future.']);
            }

            $lastPaidOn = $payment->transactions()->max('paid_on');

            if ($lastPaidOn && $paidOn->lt(Carbon::parse($lastPaidOn)->startOfDay())) {
                throw ValidationException::withMessages([
                    $dateField => 'The payment date cannot be earlier than the previous payment ('
                        .Carbon::parse($lastPaidOn)->format('d M Y').').',
                ]);
            }

            $quote = $payment->quote($paidOn);

            if ($quote['remaining'] <= 0) {
                throw ValidationException::withMessages([$amountField => 'This invoice has already been paid in full.']);
            }

            if ($amount > $quote['remaining']) {
                throw ValidationException::withMessages([
                    $amountField => 'The amount exceeds what is still owed as of '.$paidOn->format('d M Y')
                        .' (Rp '.number_format($quote['remaining'], 0, ',', '.').').',
                ]);
            }

            $transaction = $payment->transactions()->create([
                'paid_on' => $paidOn->toDateString(),
                'amount' => $amount,
                'penalty_snapshot' => $quote['penalty'],
                'late_days' => $quote['late_days'],
                'payment_method' => $method,
                'payment_proof' => $proofPath,
                'note' => $note,
                'received_by' => $receivedBy,
            ]);

            $payment->paid_amount = $quote['paid'] + $amount;
            $payment->payment_date = $paidOn->toDateString();

            if ($method) {
                $payment->payment_method = $method;
            }

            if (! $payment->principal_settled_on && (float) $payment->paid_amount >= $quote['invoice_amount']) {
                $payment->principal_settled_on = $paidOn->toDateString();
            }

            $payment->refreshOverdueStatus();

            return $transaction;
        });

        $this->refresh();

        return $transaction;
    }

    /**
     * Unpaid invoices of a tenant (ignoring cancelled contracts), with amounts as of today.
     *
     * @return Collection<int, self>
     */
    public static function outstandingForTenant(int $tenantId): Collection
    {
        return self::query()
            ->with('rental')
            ->whereIn('status', ['Unpaid', 'Partial', 'Overdue'])
            ->whereHas('rental', function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)->where('status', '!=', 'Cancelled');
            })
            ->get()
            ->each(fn (self $payment) => $payment->refreshOverdueStatus(false))
            ->filter(fn (self $payment) => (float) $payment->remaining_amount > 0)
            ->values();
    }

    public static function generateInvoiceNumber(): string
    {
        $now = now();
        $number = DocumentSequence::next('invoice', $now->format('Y-m'));

        return sprintf('INV-%s-%s-%05d', $now->format('Y'), $now->format('m'), $number);
    }
}