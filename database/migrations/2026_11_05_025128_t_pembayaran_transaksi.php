<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Place in database/migrations/.
 *
 * Adds an append-only history of money received per invoice, and the date the
 * rental price was fully covered (the penalty stops growing on that date).
 */
return new class extends Migration
{
    private const GRACE_DAYS = ['Weekly' => 3, 'Monthly' => 7, 'Yearly' => 30];

    public function up(): void
    {
        Schema::create('t_pembayaran_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('t_pembayaran')->restrictOnDelete();
            $table->date('paid_on');
            $table->decimal('amount', 15, 2);
            $table->decimal('penalty_snapshot', 15, 2)->default(0);
            $table->unsignedInteger('late_days')->default(0);
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_proof')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payment_id', 'paid_on']);
        });

        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->date('principal_settled_on')->nullable()->after('payment_date');
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::dropIfExists('t_pembayaran_transaksi');

        Schema::table('t_pembayaran', function (Blueprint $table) {
            $table->dropColumn('principal_settled_on');
        });

        // Note: due_date values rewritten by backfill() are not restored.
    }

    /**
     * 1. due_date becomes "last day without penalty" = rental start_date + grace days.
     * 2. Every payment that already has money gets one history row for that amount.
     * 3. Invoices whose price was already covered remember the date it happened.
     */
    private function backfill(): void
    {
        DB::table('t_pembayaran')->orderBy('id')->chunkById(200, function ($payments) {
            foreach ($payments as $payment) {
                $updates = [];

                $rental = DB::table('t_penyewaan')->where('id', $payment->rental_id)->first();

                if ($rental && $rental->start_date) {
                    $grace = self::GRACE_DAYS[$rental->billing_cycle] ?? 0;
                    $updates['due_date'] = Carbon::parse($rental->start_date)->addDays($grace)->toDateString();
                }

                if ((float) $payment->paid_amount > 0) {
                    $paidOn = Carbon::parse($payment->payment_date ?? $payment->created_at)->toDateString();

                    DB::table('t_pembayaran_transaksi')->insert([
                        'payment_id'       => $payment->id,
                        'paid_on'          => $paidOn,
                        'amount'           => $payment->paid_amount,
                        'penalty_snapshot' => 0,
                        'late_days'        => 0,
                        'payment_method'   => $payment->payment_method,
                        'payment_proof'    => $payment->payment_proof,
                        'note'             => 'Imported from existing payment record',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);

                    if ((float) $payment->paid_amount >= (float) $payment->invoice_amount) {
                        $updates['principal_settled_on'] = $paidOn;
                    }
                }

                if ($updates !== []) {
                    DB::table('t_pembayaran')->where('id', $payment->id)->update($updates);
                }
            }
        });
    }
};