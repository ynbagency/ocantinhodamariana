<?php
namespace App\Console\Commands;

use App\Domain\Ordering\OrderWorkflow;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'cantinho:expire-orders';
    protected $description = 'Expire online orders the restaurant did not answer in time.';

    public function handle(OrderWorkflow $workflow): int
    {
        $this->info($workflow->expireOverdue().' encomendas expiradas.');
        return self::SUCCESS;
    }
}
