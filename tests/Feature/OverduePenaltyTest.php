<?php

use App\Models\Payment;
use App\Models\Rental;

it('applies overdue penalties based on the rental billing cycle', function (string $billingCycle, int $graceDays) {
    $rental = new Rental([
        'billing_cycle' => $billingCycle,
        'start_date' => now()->subDays($graceDays + 2)->toDateString(),
    ]);

    $payment = new Payment([
        'invoice_number' => 'INV-TEST-001',
        'invoice_amount' => 1000,
        'paid_amount' => 0,
        'penalty' => 0,
        'status' => 'Unpaid',
        'due_date' => now()->subDays($graceDays + 2)->toDateString(),
    ]);

    $payment->setRelation('rental', $rental);

    $reflection = new ReflectionMethod(Payment::class, 'refreshOverdueStatus');
    $reflection->setAccessible(true);
    $reflection->invoke($payment, false);

    expect((float) $payment->penalty)->toBe(50.0)
        ->and($payment->status)->toBe('Overdue');
})->with([
    ['Weekly', 3],
    ['Monthly', 7],
    ['Yearly', 30],
]);
