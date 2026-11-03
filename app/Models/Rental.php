<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rental extends Model
{
    use HasFactory;

    protected $table = 't_penyewaan';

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

    /**
     * Resolve the tenant even if they have been soft-deleted.
     * Use this for history displays, not for active-record operations.
     */
    public function tenantWithTrashed()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    /**
     * Resolve the asset even if it has been soft-deleted.
     * Use this for history displays, not for active-record operations.
     */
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
        $today = Carbon::today()->toDateString();

        self::whereIn('status', ['Active', 'Pending'])
            ->where('end_date', '<', $today)
            ->update(['status' => 'Finished']);

        $occupiedAssetIds = self::where('status', 'Active')
            ->where('end_date', '>=', $today)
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
