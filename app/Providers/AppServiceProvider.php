<?php
namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A healthy player polls about once a minute and downloads a few blobs per release.
        // Keyed by token hash (or IP when absent) so one screen cannot starve another.
        RateLimiter::for('signage', function (Request $r) {
            $token = $r->bearerToken();
            return Limit::perMinute(120)->by('signage:'.($token ? hash('sha256', $token) : $r->ip()));
        });
    }
}
