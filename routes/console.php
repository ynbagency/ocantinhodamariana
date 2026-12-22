<?php
use App\Jobs\EvaluateScreenHealth; use App\Jobs\ExpireEditorialContent; use Illuminate\Support\Facades\Schedule;
Schedule::job(new EvaluateScreenHealth)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new ExpireEditorialContent)->everyMinute()->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('cantinho:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('cantinho:expire-orders')->everyMinute()->withoutOverlapping();
Schedule::command('cantinho:purge-order-data')->dailyAt('04:20')->withoutOverlapping();
Schedule::command('cantinho:prune-signage-blobs --days=14')->dailyAt('04:10')->withoutOverlapping();
// Lets cantinho:readiness prove the scheduler is actually running.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::put('cantinho:scheduler-heartbeat', now()->getTimestamp(), 600))->everyMinute()->name('scheduler-heartbeat');
