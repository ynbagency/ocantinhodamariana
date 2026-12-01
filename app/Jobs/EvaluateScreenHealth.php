<?php
namespace App\Jobs;

use App\Domain\Operations\RaiseOperationalEvent;
use App\Models\Screen;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EvaluateScreenHealth implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $raise = app(RaiseOperationalEvent::class);
        foreach (Screen::where('enabled',true)->get() as $screen) {
            $age = $screen->last_seen_at
                ? $screen->last_seen_at->diffInSeconds(now())
                : PHP_INT_MAX;

            if ($age > Screen::OFFLINE_AFTER_SECONDS) {
                $raise->execute(
                    'screen_offline',
                    'critical',
                    "screen:{$screen->id}:offline",
                    "Ecrã {$screen->name} sem heartbeat.",
                    ['seconds' => $age]
                );
            } else {
                $this->resolve("screen:{$screen->id}:offline");
            }

            // Talks to the server but keeps showing an older release (e.g. download failing, rollback pin).
            if ($age <= Screen::OFFLINE_AFTER_SECONDS && $screen->isStale()) {
                $raise->execute(
                    'screen_stale',
                    'warning',
                    "screen:{$screen->id}:stale",
                    "Ecrã {$screen->name} mostra conteúdo desatualizado.",
                    ['content_version' => $screen->content_version, 'expected_version' => $screen->meta['expected_version'] ?? null]
                );
            } else {
                $this->resolve("screen:{$screen->id}:stale");
            }
        }
    }

    private function resolve(string $key): void
    {
        \App\Models\OperationalEvent::where('dedupe_key',$key)->whereNull('resolved_at')->update(['resolved_at'=>now()]);
    }
}
