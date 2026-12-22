<?php
namespace App\Http\Controllers;

use App\Domain\Ordering\OrderAvailability;
use App\Domain\Ordering\OrderSettings;
use App\Domain\Ordering\OrderWorkflow;
use App\Domain\Ordering\PlaceOrder;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Customer side of take-away orders. No account: the private link is the only way to an order. */
class OrderController
{
    private const REFRESH_SECONDS = 15;

    public function create(OrderAvailability $availability, OrderSettings $settings): View
    {
        abort_unless($settings->enabled(), 404);
        return view('public.order', [
            'closed' => $availability->closedReason(),
            'groups' => $availability->items()->with('category')->orderBy('id')->get()->sortBy(fn ($i) => $i->category->position)->groupBy('menu_category_id'),
            'slots' => $availability->slots(),
            'timeout' => $settings->get('timeout'), 'lead' => $settings->get('lead'),
            'requestKey' => old('request_key', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, PlaceOrder $place, OrderSettings $settings): RedirectResponse
    {
        abort_unless($settings->enabled(), 404);
        $data = $request->validate([
            'request_key' => 'required|uuid', 'time' => 'required|date_format:H:i',
            'name' => 'required|string|max:80', 'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{9,19}$/'],
            'note' => 'nullable|string|max:300',
            'items' => 'required|array|max:100', 'items.*' => 'nullable|integer|min:0|max:20',
            'prices' => 'required|array|max:100', 'prices.*' => 'integer|min:0',
        ], [
            'request_key.*' => 'O formulário expirou. Tente outra vez.', 'time.*' => 'Escolha a hora de recolha.',
            'name.*' => 'Escreva o seu nome.', 'phone.*' => 'Escreva um número de telefone válido.', 'note.*' => 'A nota não pode ter mais de 300 caracteres.',
            'items.*' => 'Escolha entre 1 e 20 unidades por artigo.', 'prices.*' => 'O formulário expirou. Tente outra vez.',
        ]);
        $quantities = array_filter(array_map('intval', $data['items']));
        $order = $place->execute(['note' => $data['note'] ?? null] + $data, $quantities, array_map('intval', $data['prices']));
        return redirect()->route('order.show', $order->public_token);
    }

    public function show(string $token, OrderWorkflow $workflow): Response
    {
        $order = $this->find($token);
        if ($order->isOverdue()) { $workflow->move($order, 'expired'); $order->refresh(); }
        $response = response()->view('public.order-status', ['order' => $order->load('items', 'events')]);
        // Works without JavaScript and stops once the order is finished.
        return $order->isOpen() ? $response->header('Refresh', (string) self::REFRESH_SECONDS) : $response;
    }

    public function cancel(string $token, OrderWorkflow $workflow): RedirectResponse
    {
        $order = $this->find($token);
        $ok = $order->status === 'pending' && $workflow->move($order, 'cancelled');
        return redirect()->route('order.show', $token)->with($ok ? 'status' : 'error', $ok ? 'Encomenda cancelada.' : 'Já não é possível cancelar aqui. Ligue-nos, por favor.');
    }

    private function find(string $token): Order { return Order::where('public_token', $token)->firstOrFail(); }
}
