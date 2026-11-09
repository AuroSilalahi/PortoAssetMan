<?php

use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Support\Carbon;

beforeEach(function () {
    // Fixed "today" so every date below is deterministic.
    $this->travelTo(Carbon::parse('2026-11-04 10:00:00'));
});

/**
 * An unsaved invoice for a rental that started $startedDaysAgo days ago.
 */
function penaltyInvoice(
    string $cycle,
    int $startedDaysAgo,
    float $paid = 0,
    ?string $settledOn = null,
    float $price = 1000,
): Payment {
    $rental = new Rental([
        'billing_cycle' => $cycle,
        'start_date' => now()->subDays($startedDaysAgo)->toDateString(),
    ]);

    $payment = new Payment([
        'invoice_number' => 'INV-TEST',
        'invoice_amount' => $price,
        'paid_amount' => $paid,
        'penalty' => 0,
        'status' => 'Unpaid',
        'principal_settled_on' => $settledOn,
    ]);

    $payment->setRelation('rental', $rental);
    $payment->refreshOverdueStatus(false);

    return $payment;
}

it('charges no penalty up to and including the last grace day', function (string $cycle, int $graceDays) {
    $payment = penaltyInvoice($cycle, $graceDays);

    expect((float) $payment->penalty)->toBe(0.0)
        ->and($payment->status)->toBe('Unpaid')
        ->and((float) $payment->remaining_amount)->toBe(1000.0);
})->with([
    'weekly' => ['Weekly', 3],
    'monthly' => ['Monthly', 7],
    'yearly' => ['Yearly', 30],
]);

it('charges 1% of the price on the first day after the grace period', function (string $cycle, int $graceDays) {
    $payment = penaltyInvoice($cycle, $graceDays + 1);

    expect((float) $payment->penalty)->toBe(10.0)
        ->and($payment->status)->toBe('Overdue')
        ->and((float) $payment->total_payment)->toBe(1010.0)
        ->and((float) $payment->remaining_amount)->toBe(1010.0);
})->with([
    'weekly' => ['Weekly', 3],
    'monthly' => ['Monthly', 7],
    'yearly' => ['Yearly', 30],
]);

it('adds 1% of the price for every late day', function () {
    // Monthly: started 10 days ago, grace ended 3 days ago → 3 late days.
    $payment = penaltyInvoice('Monthly', 10);

    expect((float) $payment->penalty)->toBe(30.0);
});

it('charges the penalty on the full price, not on the unpaid balance', function () {
    // The tenant paid 400 of 1000 and is 3 days late: penalty is 3% of 1000, not of 600.
    $payment = penaltyInvoice('Monthly', 10, paid: 400);

    expect($payment->status)->toBe('Overdue')
        ->and((float) $payment->penalty)->toBe(30.0)
        ->and((float) $payment->remaining_amount)->toBe(630.0);   // 1000 + 30 - 400
});

it('caps the penalty at 35% of the price', function () {
    // Monthly: 34 late days = 34%, 35 late days = 35%, 36 and beyond stay at 35%.
    expect((float) penaltyInvoice('Monthly', 7 + 34)->penalty)->toBe(340.0)
        ->and((float) penaltyInvoice('Monthly', 7 + 35)->penalty)->toBe(350.0)
        ->and((float) penaltyInvoice('Monthly', 7 + 36)->penalty)->toBe(350.0)
        ->and((float) penaltyInvoice('Monthly', 7 + 400)->penalty)->toBe(350.0);

    $capped = penaltyInvoice('Monthly', 7 + 400);

    expect((float) $capped->remaining_amount)->toBe(1350.0);
});

it('rounds the penalty to whole rupiah', function () {
    // 1% of 1,250 is 12.5 → 13
    $payment = penaltyInvoice('Weekly', 4, price: 1250);

    expect((float) $payment->penalty)->toBe(13.0);
});

it('stops the penalty growing on the day the price is fully paid', function () {
    // Monthly: started 2026-10-05, grace ended 2026-10-12. Price paid on 2026-10-14 → 2 late days.
    $payment = penaltyInvoice('Monthly', 30, paid: 1000, settledOn: '2026-10-14');

    expect((float) $payment->penalty)->toBe(20.0)
        ->and((float) $payment->total_payment)->toBe(1020.0)
        ->and((float) $payment->remaining_amount)->toBe(20.0)   // the penalty is still owed
        ->and($payment->status)->toBe('Overdue');
});

it('is fully paid once the price and the frozen penalty are covered', function () {
    $payment = penaltyInvoice('Monthly', 30, paid: 1020, settledOn: '2026-10-14');

    expect((float) $payment->penalty)->toBe(20.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0)
        ->and($payment->status)->toBe('Paid');
});

it('never penalises an invoice whose price was paid inside the grace period', function () {
    $payment = penaltyInvoice('Monthly', 30, paid: 1000, settledOn: '2026-10-10');

    expect((float) $payment->penalty)->toBe(0.0)
        ->and((float) $payment->remaining_amount)->toBe(0.0)
        ->and($payment->status)->toBe('Paid');
});

it('quotes the penalty as of the chosen payment date', function () {
    $payment = penaltyInvoice('Monthly', 30);

    // Paid on the last free day → nothing. Paid 5 days later → 5%.
    $onTime = $payment->quote(Carbon::parse('2026-10-12'));
    $late = $payment->quote(Carbon::parse('2026-10-17'));

    expect($onTime['penalty'])->toBe(0)
        ->and($onTime['remaining'])->toBe(1000)
        ->and($late['late_days'])->toBe(5)
        ->and($late['penalty'])->toBe(50)
        ->and($late['remaining'])->toBe(1050);
});