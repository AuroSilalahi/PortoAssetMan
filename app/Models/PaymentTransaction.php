<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One receipt: money received for an invoice on a given date.
 * Rows are only ever added, never edited, so the payment history stays trustworthy.
 */
class PaymentTransaction extends Model
{
    protected $table = 't_pembayaran_transaksi';

    protected $fillable = [
        'paid_on',
        'amount',
        'penalty_snapshot',
        'late_days',
        'payment_method',
        'payment_proof',
        'note',
        'received_by',
    ];

    protected $casts = [
        'paid_on' => 'date',
        'amount' => 'decimal:2',
        'penalty_snapshot' => 'decimal:2',
        'late_days' => 'integer',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}