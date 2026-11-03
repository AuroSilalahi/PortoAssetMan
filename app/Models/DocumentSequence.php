<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentSequence extends Model
{
    protected $table = 'document_sequences';

    public static function preview(string $documentType, string $period): int
    {
        $lastNumber = self::query()
            ->where('document_type', $documentType)
            ->where('period', $period)
            ->value('last_number');

        return ((int) $lastNumber) + 1;
    }

    /**
     * Reserve the next number for a document type and calendar period.
     *
     * The sequence row is locked until the surrounding transaction commits,
     * preventing concurrent requests from receiving the same number.
     */
    public static function next(string $documentType, string $period): int
    {
        return DB::transaction(function () use ($documentType, $period) {
            DB::table('document_sequences')->insertOrIgnore([
                'document_type' => $documentType,
                'period' => $period,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = self::query()
                ->where('document_type', $documentType)
                ->where('period', $period)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });
    }
}
