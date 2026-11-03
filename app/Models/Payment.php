<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 't_pembayaran';

    public const PENALTY_RATE = 0.05;

    public const PENALTY_MINIMUM = 50;

    protected $fillable = [

        'rental_id',

        'invoice_number',

        'due_date',

        'payment_date',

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

        'invoice_amount' => 'decimal:2',

        'paid_amount' => 'decimal:2',

        'penalty' => 'decimal:2',

        'total_payment' => 'decimal:2',

        'remaining_amount' => 'decimal:2',

    ];

    public function rental()
    {
        return $this->belongsTo(Rental::class);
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

        $graceDays = match ($rental->billing_cycle) {
            'Weekly' => 3,
            'Monthly' => 7,
            'Yearly' => 30,
            default => 0,
        };

        $dueDate = $this->due_date ? Carbon::parse($this->due_date) : null;
        $now = Carbon::now();

        $isOverdue = $dueDate && $now->greaterThan($dueDate->copy()->addDays($graceDays));

        if ($this->paid_amount >= $this->invoice_amount) {
            $this->remaining_amount = 0;
            $this->status = 'Paid';
        } elseif ($isOverdue) {
            $penaltyAmount = max(self::PENALTY_MINIMUM, (float) $this->invoice_amount * self::PENALTY_RATE);
            $this->penalty = $penaltyAmount;
            $this->remaining_amount = max($this->invoice_amount + $penaltyAmount - $this->paid_amount, 0);
            $this->status = 'Overdue';
        } else {
            $this->penalty = 0;
            $this->remaining_amount = max($this->invoice_amount - $this->paid_amount, 0);
            $this->status = $this->paid_amount >= $this->invoice_amount ? 'Paid' : ($this->paid_amount > 0 ? 'Partial' : 'Unpaid');
        }

        $this->total_payment = $this->paid_amount + $this->penalty;

        if ($persist) {
            $this->save();
        }
    }

    public static function generateInvoiceNumber(): string
    {
        $now = now();
        $number = DocumentSequence::next('invoice', $now->format('Y-m'));

        return sprintf('INV-%s-%s-%05d', $now->format('Y'), $now->format('m'), $number);
    }
}
