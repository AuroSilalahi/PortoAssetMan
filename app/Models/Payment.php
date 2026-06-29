<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;

    protected $table = 't_rental_payment';

    protected $fillable = [

        'rental_id',

        'invoice_number',

        'due_date',

        'payment_date',

        'amount',

        'penalty',

        'total',

        'payment_method',

        'status',

        'payment_proof',

    ];

    public function rental()
    {
        return $this->belongsTo(Rental::class);
    }
}