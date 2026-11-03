<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Rental;

class SystemStatusSynchronizer
{
    /**
     * Synchronize time-based rental, asset, and payment statuses.
     */
    public function sync(): void
    {
        Rental::syncStatuses();
        Payment::syncStatuses();
    }
}
