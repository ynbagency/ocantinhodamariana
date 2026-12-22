<?php
namespace App\Domain\Ordering;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    private const MAX_PENDING_PER_PHONE = 2;

    public function __construct(private OrderSettings $settings, private OrderAvailability $availability) {}

    /**
     * @param array{request_key:string, name:string, phone:string, note:?string, time:string} $data
     * @param array<int,int> $quantities menu item id => quantity
     * @param array<int,int> $seenPrices menu item id => price in cents shown to the customer
     */
    public function execute(array $data, array $quantities, array $seenPrices): Order
    {
        return DB::transaction(function () use ($data, $quantities, $seenPrices) {
            $this->settings->lock();
            if ($existing = Order::where('request_key', $data['request_key'])->first()) return $existing;

            if ($this->availability->closedReason() !== null) $this->fail('order', 'As encomendas online fecharam entretanto. Ligue-nos, por favor.');
            $slot = collect($this->availability->freeSlots())->firstWhere('time', $data['time']);
            if (!$slot) $this->fail('time', 'Essa hora já não está disponível. Escolha outra.');

            $items = $this->availability->items()->whereIn('id', array_keys($quantities))->get()->keyBy('id');
            $lines = []; $total = 0;
            foreach ($quantities as $id => $quantity) {
                $item = $items[$id] ?? null;
                if (!$item || OrderAvailability::soldOut($item)) $this->fail('items', ($item?->name ?? 'Um dos artigos').' esgotou entretanto. Reveja a encomenda.');
                if (($seenPrices[$id] ?? null) !== $item->price_cents) $this->fail('items', 'O preço de '.$item->name.' mudou. Reveja o total antes de enviar.');
                $lines[] = ['menu_item_id' => $item->id, 'name' => $item->name, 'unit_price_cents' => $item->price_cents, 'quantity' => $quantity];
                $total += $item->price_cents * $quantity;
            }
            if ($lines === []) $this->fail('items', 'Escolha pelo menos um artigo.');

            $phone = preg_replace('/\s+/', '', $data['phone']);
            if (Order::where('customer_phone', $phone)->where('status', 'pending')->where('expires_at', '>', now())->count() >= self::MAX_PENDING_PER_PHONE) {
                $this->fail('order', 'Já tem encomendas à espera de resposta. Aguarde ou ligue-nos.');
            }

            $order = Order::create([
                'request_key' => $data['request_key'], 'public_token' => Str::random(48), 'status' => 'pending',
                'customer_name' => $data['name'], 'customer_phone' => $phone, 'note' => $data['note'],
                'pickup_at' => $slot['at'], 'total_cents' => $total,
                'expires_at' => now()->addMinutes((int) $this->settings->get('timeout')),
            ]);
            $order->items()->createMany($lines);
            $order->events()->create(['status' => 'pending']);
            return $order;
        });
    }

    private function fail(string $field, string $message): never { throw ValidationException::withMessages([$field => $message]); }
}
