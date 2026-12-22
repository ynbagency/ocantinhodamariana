<?php
namespace App\Domain\Ordering;

use App\Domain\Operations\RaiseOperationalEvent;
use App\Models\OperationalEvent;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/** Every status change goes through here: one row lock, one table of allowed steps. */
class OrderWorkflow
{
    public function __construct(private RaiseOperationalEvent $raise) {}

    /** @return bool false when the order is no longer in a state that allows this step */
    public function move(Order $order, string $to, ?int $userId = null, array $extra = []): bool
    {
        return DB::transaction(function () use ($order, $to, $userId, $extra) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $late = $locked->isOverdue() && $to !== 'expired';
            if ($late) $to = 'expired'; // answering after the deadline must not revive the order
            if (!in_array($to, Order::NEXT[$locked->status] ?? [], true)) return false;
            if ($to === 'expired' && !$locked->isOverdue()) return false;

            $locked->update(($late ? [] : $extra) + ['status' => $to]);
            $locked->events()->create(['status' => $to, 'user_id' => $late ? null : $userId]);
            if ($to === 'expired') {
                $this->raise->execute('order_expired', 'critical', 'orders:expired', 'Uma encomenda expirou sem resposta.', ['order_id' => $locked->id]);
            } elseif ($to === 'accepted') {
                OperationalEvent::where('dedupe_key', 'orders:expired')->whereNull('resolved_at')->update(['resolved_at' => now()]);
            }
            return !$late;
        });
    }

    public function expireOverdue(): int
    {
        return Order::where('status', 'pending')->where('expires_at', '<=', now())->get()->filter(fn ($o) => $this->move($o, 'expired'))->count();
    }
}
