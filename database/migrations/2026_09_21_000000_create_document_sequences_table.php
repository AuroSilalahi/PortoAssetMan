<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30);
            $table->string('period', 7);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['document_type', 'period']);
        });

        $sequences = [];

        foreach (DB::table('t_penyewaan')->pluck('contract_number') as $number) {
            $this->collectSequence($sequences, 'contract', $number, 'CTR');
        }

        foreach (DB::table('t_pembayaran')->pluck('invoice_number') as $number) {
            $this->collectSequence($sequences, 'invoice', $number, 'INV');
        }

        foreach ($sequences as $sequence) {
            DB::table('document_sequences')->insert([
                ...$sequence,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }

    /**
     * Keep the new sequence aligned with numbers created before this migration.
     *
     * @param array<string, array{document_type: string, period: string, last_number: int}> $sequences
     */
    private function collectSequence(array &$sequences, string $type, string $number, string $prefix): void
    {
        if (! preg_match("/^{$prefix}-(\\d{4})-(\\d{2})-(\\d+)$/", $number, $matches)) {
            return;
        }

        $period = "{$matches[1]}-{$matches[2]}";
        $key = "{$type}:{$period}";
        $lastNumber = (int) $matches[3];

        if (! isset($sequences[$key]) || $lastNumber > $sequences[$key]['last_number']) {
            $sequences[$key] = [
                'document_type' => $type,
                'period' => $period,
                'last_number' => $lastNumber,
            ];
        }
    }
};
