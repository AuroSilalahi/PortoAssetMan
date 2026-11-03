<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'm_penyewa';

    protected $fillable = [
        'tenant_code',
        'name',
        'nik',
        'phone',
        'email',
        'address',
        'npwp',
        'emergency_contact',
        'notes',
    ];

    public function rentals()
    {
        return $this->hasMany(Rental::class);
    }

    public function scopeVisibleTo($query, User $user)
    {
        if (! $user->isStaff()) {
            return $query;
        }

        if (! $user->wilayah_id) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('rentals.asset', function ($assetQuery) use ($user) {
            $assetQuery->where('wilayah_id', $user->wilayah_id);
        });
    }

    public static function generateCode(): string
    {
        $year = now()->format('Y');

        $lastTenant = self::whereYear('created_at', $year)
            ->latest('id')
            ->first();

        $number = $lastTenant
            ? ((int) substr($lastTenant->tenant_code, -5)) + 1
            : 1;

        return sprintf('TEN-%s-%05d', $year, $number);
    }
}
