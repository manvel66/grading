<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batas request per menit ke API AI agar tidak kena rate limit penyedia.
        // Catatan: untuk job di queue, Laravel memanggil limiter dengan objek job
        // (bukan Illuminate\Http\Request), jadi parameter ini sengaja tanpa type hint.
        RateLimiter::for('ai', function ($context = null) {
            $perMenit = (int) config('services.ai.requests_per_minute', 30);

            return Limit::perMinute($perMenit)->by('ai');
        });
    }
}
