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

it('applies an overdue penalty to a partial payment balance', function () {
    $rental = new Rental([
        'billing_cycle' => 'Monthly',
    ]);

    $payment = new Payment([
        'invoice_number' => 'INV-TEST-002',
        'invoice_amount' => 1000,
        'paid_amount' => 400,
        'penalty' => 0,
        'status' => 'Partial',
        'due_date' => now()->subDays(8)->toDateString(),
    ]);

    $payment->setRelation('rental', $rental);
    $payment->refreshOverdueStatus(false);

    expect($payment->status)->toBe('Overdue')
        ->and((float) $payment->penalty)->toBe(50.0)
        ->and((float) $payment->remaining_amount)->toBe(650.0);
});

it('does not penalize a fully paid invoice after its grace period', function () {
    $rental = new Rental([
        'billing_cycle' => 'Monthly',
    ]);

    $payment = new Payment([
        'invoice_number' => 'INV-TEST-003',
        'invoice_amount' => 1000,
        'paid_amount' => 1000,
        'penalty' => 0,
        'status' => 'Paid',
        'due_date' => now()->subDays(8)->toDateString(),
    ]);

    $payment->setRelation('rental', $rental);
    $payment->refreshOverdueStatus(false);

    expect($payment->status)->toBe('Paid')
        ->and((float) $payment->penalty)->toBe(0.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0);
});
