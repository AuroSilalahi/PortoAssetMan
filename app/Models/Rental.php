<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Rental extends Model
{
    use HasFactory;

    protected $table = 't_penyewaan';

    public const PENDING_HOLD_DAYS = [
        'Weekly' => 1,
        'Monthly' => 3,
        'Yearly' => 7,
    ];

    protected $fillable = [
        'asset_id',
        'asset_name_snapshot',
        'tenant_id',
        'tenant_name_snapshot',
        'contract_number',
        'billing_cycle',
        'start_date',
        'end_date',
        'price',
        'deposit',
        'status',
    ];

    public function tenantWithTrashed()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function assetWithTrashed()
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'rental_id');
    }

    public function scopeVisibleTo($query, User $user)
    {
        if (! $user->isStaff()) {
            return $query;
        }

        if (! $user->wilayah_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('asset', function ($assetQuery) use ($user) {
            $assetQuery->where('wilayah_id', $user->wilayah_id);
        });
    }


    public static function holdDaysFor(?string $billingCycle): int
    {
        return self::PENDING_HOLD_DAYS[$billingCycle] ?? 0;
    }

    public function holdEndsOn(): ?Carbon
    {
        if (! $this->start_date) {
            return null;
        }

        return Carbon::parse($this->start_date)
            ->startOfDay()
            ->addDays(self::holdDaysFor($this->billing_cycle));
    }


    public function cancelContract(): void
    {
        DB::transaction(function () {
            $this->update(['status' => 'Cancelled']);

            Payment::query()
                ->where('rental_id', $this->getKey())
                ->where('status', '!=', 'Cancelled')
                ->update([
                    'status' => 'Cancelled',
                    'remaining_amount' => 0,
                ]);

            Asset::query()
                ->whereKey($this->asset_id)
                ->whereIn('status', ['Occupied', 'Reserved'])
                ->update(['status' => 'Available']);
        });
    }

    public function activateIfDue(): void
    {
        if ($this->status !== 'Pending') {
            return;
        }

        if (Carbon::parse($this->start_date)->startOfDay()->gt(Carbon::today())) {
            return;
        }

        if (! $this->payments()->where('paid_amount', '>', 0)->exists()) {
            return;
        }

        $this->update(['status' => 'Active']);

        Asset::query()->whereKey($this->asset_id)->update(['status' => 'Occupied']);
    }


    public static function generateContractNumber(): string
    {
        $now = now();
        $number = DocumentSequence::next('contract', $now->format('Y-m'));

        return sprintf('CTR-%s-%s-%05d', $now->format('Y'), $now->format('m'), $number);
    }

    public static function previewContractNumber(): string
    {
        $now = now();
        $number = DocumentSequence::preview('contract', $now->format('Y-m'));

        return sprintf('CTR-%s-%s-%05d', $now->format('Y'), $now->format('m'), $number);
    }


    public static function syncStatuses(): void
    {
        $today = Carbon::today();
        $todayString = $today->toDateString();

        foreach (self::PENDING_HOLD_DAYS as $cycle => $days) {
            self::query()
                ->where('status', 'Pending')
                ->where('billing_cycle', $cycle)
                ->where('start_date', '<', $today->copy()->subDays($days)->toDateString())
                ->whereDoesntHave('payments', fn ($query) => $query->where('paid_amount', '>', 0))
                ->eachById(function (self $rental): void {
                    $rental->cancelContract();
                });
        }

        self::query()
            ->where('status', 'Pending')
            ->where('start_date', '<=', $todayString)
            ->eachById(function (self $rental): void {
                $rental->activateIfDue();
            });

        self::whereIn('status', ['Active', 'Pending'])
            ->where('end_date', '<', $todayString)
            ->update(['status' => 'Finished']);

        $occupiedAssetIds = self::where('status', 'Active')
            ->where('end_date', '>=', $todayString)
            ->pluck('asset_id')
            ->unique();

        Asset::whereIn('id', $occupiedAssetIds)
            ->where('status', '!=', 'Occupied')
            ->update(['status' => 'Occupied']);

        Asset::where('status', 'Occupied')
            ->whereNotIn('id', $occupiedAssetIds)
            ->update(['status' => 'Available']);
    }
}
