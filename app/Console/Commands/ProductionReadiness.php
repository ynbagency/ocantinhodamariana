<?php
namespace App\Console\Commands;

use App\Domain\Restaurant\RestaurantFacts;
use App\Domain\Social\MetaConfig;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductionReadiness extends Command
{
    protected $signature = 'cantinho:readiness';
    protected $description = 'Validate production prerequisites without changing business data.';

    public function handle(RestaurantFacts $facts): int
    {
        $checks = [];
        $checks['APP_ENV production'] = app()->environment('production');
        $checks['APP_DEBUG disabled'] = !config('app.debug');
        $checks['APP_KEY configured'] = (bool) config('app.key');
        $checks['HTTPS APP_URL'] = str_starts_with((string) config('app.url'), 'https://');
        try { DB::select('select 1'); $checks['database'] = true; } catch (\Throwable) { $checks['database'] = false; }
        $checks['storage writable'] = $this->probe(fn () => tap('health/readiness-'.bin2hex(random_bytes(4)), function ($n) {
            Storage::disk('local')->put($n, 'ok'); throw_unless(Storage::disk('local')->exists($n), \RuntimeException::class); Storage::disk('local')->delete($n);
        }));
        $checks['cache reachable'] = $this->probe(function () { $k = 'readiness:'.bin2hex(random_bytes(4)); Cache::put($k, 1, 10); throw_unless(Cache::get($k) === 1, \RuntimeException::class); Cache::forget($k); });
        $checks['queue not sync'] = config('queue.default') !== 'sync';
        $checks['email delivery configured'] = !in_array(config('mail.default'), ['log', 'array', null], true);
        $checks['GD image extension'] = function_exists('imagecreatefromstring') && function_exists('imagejpeg');
        $checks['public storage link'] = is_link(public_path('storage')) || is_dir(public_path('storage'));
        $checks['admin account exists'] = $this->probe(fn () => throw_unless(User::where('role', 'admin')->exists(), \RuntimeException::class));
        $checks['signage screen provisioned'] = $this->probe(fn () => throw_unless(Screen::where('enabled', true)->exists(), \RuntimeException::class));
        $checks['scheduler heartbeat (<5 min)'] = $this->probe(fn () => throw_unless(
            Cache::get('cantinho:scheduler-heartbeat', 0) > now()->subMinutes(5)->getTimestamp(), \RuntimeException::class));

        // Social is optional; when switched on, at least one channel must be able to publish.
        $social = [];
        foreach (MetaConfig::CHANNELS as $channel) if ($p = MetaConfig::problems($channel)) $social[] = "{$channel}: ".implode(', ', $p);
        $checks['social channels (only if META_ENABLED)'] = !config('services.meta.enabled') || count($social) < count(MetaConfig::CHANNELS);

        $missing = $this->probe(fn () => $facts->missing(), ['(erro ao ler os factos)']);
        $checks['restaurant facts confirmed'] = $missing === [];

        foreach ($checks as $name => $ok) $this->line(($ok ? '[OK] ' : '[FAIL] ').$name);
        if ($missing) $this->line('       por confirmar: '.implode(', ', $missing));
        if (config('services.meta.enabled') && $social) $this->line('       redes: '.implode('; ', $social));

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    /** Runs a probe; false (or $fallback) on any exception. */
    private function probe(callable $fn, mixed $fallback = false): mixed
    {
        try { $r = $fn(); return $fallback === false ? true : $r; } catch (\Throwable) { return $fallback; }
    }
}
