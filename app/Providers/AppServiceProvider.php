<?php
namespace App\Providers;

use App\Domain\Ordering\OrderSettings;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(OrderSettings::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('operation.partials.pagination');

        RateLimiter::for('orders', fn (Request $r) => [Limit::perMinute(5)->by('orders:'.$r->ip()), Limit::perHour(20)->by('orders-hour:'.$r->ip())]);

        // Six digits are only safe if guesses are scarce: limited per account, whatever the IP.
        RateLimiter::for('two-factor', fn (Request $r) => [
            Limit::perMinute(5)->by('2fa:'.($r->session()->get(LoginController::PENDING.'.id') ?? $r->ip())),
            Limit::perHour(30)->by('2fa-hour:'.($r->session()->get(LoginController::PENDING.'.id') ?? $r->ip())),
        ]);
        RateLimiter::for('account-link', fn (Request $r) => Limit::perMinute(6)->by('account-link:'.$r->ip()));

        // A healthy player polls about once a minute and downloads a few blobs per release.
        // Keyed by token hash (or IP when absent) so one screen cannot starve another.
        RateLimiter::for('signage', function (Request $r) {
            $token = $r->bearerToken();
            return Limit::perMinute(120)->by('signage:'.($token ? hash('sha256', $token) : $r->ip()));
        });
    }
}
