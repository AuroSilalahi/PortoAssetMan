<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Register @idr Blade directive — calls the global idr() helper from app/helpers.php
        // Usage: @idr($price)  →  Rp 2.000.000
        Blade::directive('idr', function (string $expression) {
            return "<?php echo idr($expression); ?>";
        });
    }
}
