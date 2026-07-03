<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 't_pembayaran';

    protected $fillable = [

        'rental_id',

        'invoice_number',

        'due_date',

        'payment_date',

        'invoice_amount',

        'paid_amount',

        'penalty',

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

        'remaining_amount' => 'decimal:2',

    ];

    public function rental()
    {
        return $this->belongsTo(Rental::class);
    }

    public static function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        $last = self::latest('id')->first();

        $number = $last
            ? ((int) substr($last->invoice_number, -5)) + 1
            : 1;

        return sprintf('INV-%s-%s-%05d', $year, $month, $number);
    }
}