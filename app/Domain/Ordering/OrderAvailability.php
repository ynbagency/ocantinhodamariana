<?php
namespace App\Domain\Ordering;

use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Decides whether the site may take an order now, for which items and pickup times. */
class OrderAvailability
{
    private const ATTENDED = 'orders:attended-at';
    /** Longer than the one-minute timer throttling browsers apply to background tabs. */
    public const ATTENDED_SECONDS = 150;

    public function __construct(private OrderSettings $settings) {}

    /** Called while a restaurant device has its order alerts switched on. */
    public function markAttended(): void { Cache::put(self::ATTENDED, now()->getTimestamp(), self::ATTENDED_SECONDS * 2); }

    /** MASTER_SPEC §15: never take orders in a channel that staff do not monitor. */
    public function attended(): bool { return (int) Cache::get(self::ATTENDED, 0) >= now()->getTimestamp() - self::ATTENDED_SECONDS; }

    /** null when orders are open; otherwise disabled | paused | unattended | full */
    public function closedReason(): ?string
    {
        return match (true) {
            !$this->settings->enabled() => 'disabled',
            $this->settings->paused() => 'paused',
            !$this->attended() => 'unattended',
            $this->freeSlots() === [] => 'full',
            default => null,
        };
    }

    /** Fixed-price items marked for ordering. Weighed items are excluded: their price depends on the scale. */
    public function items(): Builder
    {
        return MenuItem::query()->visible()->where('orderable', true)->whereNotNull('price_cents')->whereNull('unit');
    }

    public static function soldOut(MenuItem $item): bool { return $item->sold_out_on?->isToday() ?? false; }

    /** @return list<array{time:string, at:Carbon, taken:int, state:string}> state: free | full | past */
    public function slots(): array
    {
        $step = max(5, (int) $this->settings->get('interval'));
        $capacity = (int) $this->settings->get('capacity');
        $earliest = now()->addMinutes((int) $this->settings->get('lead'));
        $taken = Order::whereDate('pickup_at', today())->whereIn('status', Order::OCCUPYING)
            ->where(fn ($q) => $q->where('status', '!=', 'pending')->orWhere('expires_at', '>', now()))
            ->get(['pickup_at'])->countBy(fn ($o) => $o->pickup_at->format('H:i'));
        $slots = [];
        foreach ($this->settings->get('windows') as [$from, $to]) {
            $end = today()->setTimeFromTimeString($to);
            for ($at = today()->setTimeFromTimeString($from); $at->lte($end); $at = $at->copy()->addMinutes($step)) {
                $time = $at->format('H:i'); $n = $taken[$time] ?? 0;
                $slots[$time] = ['time' => $time, 'at' => $at, 'taken' => $n, 'state' => $at->lt($earliest) ? 'past' : ($n >= $capacity ? 'full' : 'free')];
            }
        }
        ksort($slots);
        return array_values($slots);
    }

    /** @return list<array{time:string, at:Carbon, taken:int, state:string}> */
    public function freeSlots(): array { return array_values(array_filter($this->slots(), fn ($s) => $s['state'] === 'free')); }
}
