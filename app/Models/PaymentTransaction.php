<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PaymentTransaction extends Model
{
    public const PROOF_DISK = 's3';

    public const PROOF_FOLDER = 'payments/proofs';

    public const LEGACY_PROOF_DISK = 'public';

    protected $table = 't_pembayaran_transaksi';

    protected $fillable = [
        'paid_on',
        'amount',
        'principal_amount',
        'penalty_amount',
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
        'principal_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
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

    public static function diskFor(string $path): string
    {
        return str_starts_with($path, self::PROOF_FOLDER.'/')
            ? self::PROOF_DISK
            : self::LEGACY_PROOF_DISK;
    }

    public static function storeProof(int $paymentId, UploadedFile $file): string
    {
        $path = Storage::disk(self::PROOF_DISK)->putFile(self::PROOF_FOLDER.'/'.$paymentId, $file);

        if (! $path) {
            throw new \RuntimeException('The payment proof upload returned an empty path.');
        }

        return $path;
    }

    public static function discardProof(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            Storage::disk(self::diskFor($path))->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Could not remove an orphaned payment proof', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
