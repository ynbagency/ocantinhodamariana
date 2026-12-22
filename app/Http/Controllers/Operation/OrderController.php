<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Operations\Audit;
use App\Domain\Ordering\OrderAvailability;
use App\Domain\Ordering\OrderSettings;
use App\Domain\Ordering\OrderWorkflow;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController
{
    public function index(Request $request, OrderSettings $settings, OrderAvailability $availability, OrderWorkflow $workflow): View
    {
        $workflow->expireOverdue();
        $orders = Order::with('items')
            ->where(fn ($q) => $q->whereIn('status', array_keys(Order::NEXT))->orWhere('updated_at', '>=', today()))
            ->orderBy('pickup_at')->orderBy('id')->get();
        $data = [
            'pending' => $orders->where('status', 'pending'),
            'active' => $orders->whereIn('status', ['accepted', 'preparing', 'ready']),
            'closed' => $orders->reject->isOpen()->sortByDesc('updated_at')->take(30),
        ];
        if ($request->boolean('parcial')) return view('operation.partials.order-queue', $data);
        return view('operation.orders', $data + ['settings' => $settings, 'closedReason' => $availability->closedReason(), 'signature' => $this->state()['signature']]);
    }

    /** Polled by every backoffice page while ordering is on. */
    public function poll(): JsonResponse { return response()->json($this->state()); }

    /** Sent only by a device whose sound alerts are on. Without it the site stops taking orders. */
    public function presence(OrderAvailability $availability): JsonResponse
    {
        $availability->markAttended();
        return response()->json($this->state());
    }

    public function move(Request $request, Order $order, OrderWorkflow $workflow, Audit $audit): RedirectResponse
    {
        $to = $request->validate(['to' => 'required|in:accepted,preparing,ready,collected,cancelled'], ['to.*' => 'Passo inválido.'])['to'];
        // Before acceptance the restaurant rejects (with a reason); "cancelled" there belongs to the customer.
        if ($order->status === 'pending' && $to === 'cancelled') throw ValidationException::withMessages(['order' => 'Rejeite a encomenda e indique o motivo.']);
        $this->apply($workflow->move($order, $to, $request->user()->id));
        $audit->write('order.'.$to, $order, ['title' => $order->number()], $request);
        return redirect()->route('operation.orders')->with('status', 'Encomenda '.$order->number().': '.mb_strtolower(Order::LABELS[$to]).'.');
    }

    public function reject(Request $request, Order $order, OrderWorkflow $workflow, Audit $audit): RedirectResponse
    {
        $data = $request->validate(
            ['reason' => 'required|in:'.implode(',', array_keys(Order::REJECT_REASONS)), 'message' => 'nullable|string|max:200', 'sold_out' => 'nullable|array', 'sold_out.*' => 'integer'],
            ['reason.*' => 'Escolha um motivo.', 'message.*' => 'A mensagem não pode ter mais de 200 caracteres.', 'sold_out.*' => 'Artigo inválido.'],
        );
        $this->apply($workflow->move($order, 'rejected', $request->user()->id, ['reject_reason' => $data['reason'], 'reject_message' => $data['message'] ?? null]));
        if ($data['reason'] === 'sold_out' && !empty($data['sold_out'])) {
            // Only items of this order can be marked from here.
            MenuItem::whereIn('id', $order->items()->whereIn('menu_item_id', $data['sold_out'])->pluck('menu_item_id'))->update(['sold_out_on' => today()->toDateString()]);
        }
        $audit->write('order.rejected', $order, ['title' => $order->number()], $request);
        return redirect()->route('operation.orders')->with('status', 'Encomenda '.$order->number().' recusada.');
    }

    public function settings(OrderSettings $settings, OrderAvailability $availability): View
    {
        return view('operation.order-settings', [
            'settings' => $settings, 'slots' => $availability->slots(), 'items' => $availability->items()->orderBy('name')->get(),
        ]);
    }

    public function updateSettings(Request $request, OrderSettings $settings, OrderAvailability $availability, Audit $audit): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'from' => 'required|array|size:2', 'to' => 'required|array|size:2',
            'from.*' => 'nullable|date_format:H:i', 'to.*' => 'nullable|date_format:H:i',
            'interval' => 'required|integer|in:10,15,20,30,60', 'capacity' => 'required|integer|min:1|max:50',
            'lead' => 'required|integer|min:0|max:240', 'timeout' => 'required|integer|min:2|max:30',
        ], [
            'from.*' => 'Escreva as horas no formato 12:00.', 'to.*' => 'Escreva as horas no formato 14:30.', 'interval.*' => 'Escolha um intervalo da lista.',
            'capacity.*' => 'As encomendas por intervalo vão de 1 a 50.', 'lead.*' => 'A preparação vai de 0 a 240 minutos.', 'timeout.*' => 'O tempo para responder vai de 2 a 30 minutos.', 'enabled.*' => 'Escolha se aceita encomendas.',
        ]);
        $windows = [];
        foreach ([0, 1] as $i) {
            $from = $data['from'][$i] ?? null; $to = $data['to'][$i] ?? null;
            if (!$from && !$to) continue;
            if (!$from || !$to || $from >= $to) throw ValidationException::withMessages(['from' => 'Em cada horário, a hora de fim tem de ser depois da hora de início.']);
            $windows[] = [$from, $to];
        }
        if ($data['enabled'] && $windows === []) throw ValidationException::withMessages(['from' => 'Defina pelo menos um horário antes de aceitar encomendas.']);
        if ($data['enabled'] && !$availability->items()->exists()) throw ValidationException::withMessages(['enabled' => 'Marque primeiro na carta que artigos se podem encomendar.']);
        $settings->save(['enabled' => (bool) $data['enabled'], 'windows' => $windows] + array_map('intval', array_intersect_key($data, array_flip(['interval', 'capacity', 'lead', 'timeout']))));
        $audit->write('order.settings_updated', null, [], $request);
        return redirect()->route('operation.orders.settings')->with('status', $data['enabled'] ? 'Encomendas ligadas. Ligue os alertas num dispositivo do restaurante para o site começar a aceitar.' : 'Guardado. O site não aceita encomendas.');
    }

    public function pause(Request $request, OrderSettings $settings, Audit $audit): RedirectResponse
    {
        $pause = !$settings->paused();
        $settings->save(['paused_on' => $pause ? today()->toDateString() : null]);
        $audit->write($pause ? 'order.paused' : 'order.resumed', null, [], $request);
        return back()->with('status', $pause ? 'Encomendas em pausa até ao fim do dia. As que já entraram continuam na lista.' : 'O site volta a aceitar encomendas.');
    }

    public function soldOut(Request $request, MenuItem $item, Audit $audit): RedirectResponse
    {
        $soldOut = !OrderAvailability::soldOut($item);
        $item->update(['sold_out_on' => $soldOut ? today()->toDateString() : null]);
        $audit->write($soldOut ? 'order.item_sold_out' : 'order.item_available', $item, ['name' => $item->name], $request);
        return back()->with('status', $item->name.($soldOut ? ' esgotado para hoje.' : ' disponível outra vez.'));
    }

    private function apply(bool $moved): void
    {
        if (!$moved) throw ValidationException::withMessages(['order' => 'Esta encomenda já mudou de estado ou expirou. Veja a lista atualizada.']);
    }

    private function state(): array
    {
        $open = Order::whereIn('status', array_keys(Order::NEXT))->orderBy('id')->get(['id', 'status', 'expires_at']);
        $pending = $open->where('status', 'pending')->reject->isOverdue();
        return ['pending' => $pending->count(), 'signature' => md5($open->map(fn ($o) => $o->id.$o->status.($o->isOverdue() ? 'x' : ''))->implode(','))];
    }
}
