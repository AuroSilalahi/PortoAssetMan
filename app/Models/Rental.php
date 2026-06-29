<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Rental extends Model
{
    use HasFactory;

    protected $table = 't_penyewaan';

    protected $fillable = [
        'asset_id',
        'tenant_id',
        'contract_number',
        'billing_cycle',
        'start_date',
        'end_date',
        'price',
        'deposit',
        'status',
    ];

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
    public static function generateContractNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        $lastRental = self::latest('id')->first();

        $number = $lastRental
            ? ((int) substr($lastRental->contract_number, -5)) + 1
            : 1;

        return sprintf('CTR-%s-%s-%05d', $year, $month, $number);
    }
}