<?php

use App\Models\Payment;
use App\Models\Rental;

it('generates independent, sequential contract and invoice numbers', function () {
    $period = now()->format('Y-m');

    expect(Rental::generateContractNumber())
        ->toBe("CTR-{$period}-00001")
        ->and(Rental::previewContractNumber())
        ->toBe("CTR-{$period}-00002")
        ->and(Rental::generateContractNumber())
        ->toBe("CTR-{$period}-00002")
        ->and(Payment::generateInvoiceNumber())
        ->toBe("INV-{$period}-00001");
});
