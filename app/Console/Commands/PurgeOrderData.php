<?php
namespace App\Console\Commands;

use App\Models\OperationalEvent;
use App\Models\Order;
use Illuminate\Console\Command;

/** Keeps items and totals for statistics, but removes who ordered (GDPR storage limitation). */
class PurgeOrderData extends Command
{
    public const RETENTION_DAYS = 30;

    protected $signature = 'cantinho:purge-order-data';
    protected $description = 'Erase name, phone and notes from orders older than the retention period.';

    public function handle(): int
    {
        $count = Order::where('created_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->where(fn ($q) => $q->whereNotNull('customer_name')->orWhereNotNull('customer_phone')->orWhereNotNull('note')->orWhereNotNull('reject_message'))
            ->update(['customer_name' => null, 'customer_phone' => null, 'note' => null, 'reject_message' => null]);
        OperationalEvent::where('type', 'order_expired')->whereNull('resolved_at')->where('updated_at', '<', now()->subDay())->update(['resolved_at' => now()]);
        $this->info($count.' encomendas sem dados pessoais.');
        return self::SUCCESS;
    }
}
