@foreach($pending as $order)
<article class="card order-new" id="encomenda-{{ $order->id }}">
 <div class="order-top"><h2>{{ $order->number() }} · {{ $order->customer_name }}</h2><span class="badge warn">Responder até {{ $order->expires_at->format('H:i') }}</span></div>
 @include('operation.partials.order-lines')
 <form method="post" action="{{ route('operation.orders.move',$order) }}">@csrf<button class="btn primary full" name="to" value="accepted">Aceitar</button></form>
 <details class="order-reject"><summary>Rejeitar…</summary>
 <form method="post" action="{{ route('operation.orders.reject',$order) }}">@csrf
  <fieldset class="role-choice"><legend>Porque não pode aceitar?</legend>
  @foreach(\App\Models\Order::REJECT_REASONS as $value=>$label)<label class="check"><input type="radio" name="reason" value="{{ $value }}" required><span>{{ $label }}</span></label>@endforeach</fieldset>
  <fieldset class="role-choice"><legend>Se esgotou, marcar para hoje</legend>
  @foreach($order->items->whereNotNull('menu_item_id') as $item)<label class="check"><input type="checkbox" name="sold_out[]" value="{{ $item->menu_item_id }}"><span>{{ $item->name }}</span></label>@endforeach</fieldset>
  <label>Mensagem para o cliente <small class="muted">opcional</small><input name="message" maxlength="200"></label>
  <button class="btn danger solid full">Rejeitar encomenda</button>
 </form></details>
</article>
@endforeach
<h2 class="order-heading">Em curso</h2>
@forelse($active as $order)
<article class="card" id="encomenda-{{ $order->id }}">
 <div class="order-top"><h3>{{ $order->number() }} · {{ $order->pickup_at->format('H:i') }} · {{ $order->customer_name }}</h3><span class="badge {{ $order->tone() }}">{{ $order->label() }}</span></div>
 @include('operation.partials.order-lines')
 @php([$next,$action]=['accepted'=>['preparing','Começar a preparar'],'preparing'=>['ready','Marcar como pronta'],'ready'=>['collected','Entregue ao cliente']][$order->status])
 <form method="post" action="{{ route('operation.orders.move',$order) }}">@csrf<button class="btn primary full" name="to" value="{{ $next }}">{{ $action }}</button></form>
 <details class="order-reject"><summary>Cancelar…</summary><form method="post" action="{{ route('operation.orders.move',$order) }}">@csrf<p class="muted">Ligue primeiro ao cliente. Esta encomenda já foi aceite.</p><button class="btn danger full" name="to" value="cancelled">Cancelar encomenda</button></form></details>
</article>
@empty<p class="muted">Não há encomendas em curso.</p>@endforelse
@if($closed->isNotEmpty())<details class="card"><summary><strong>Fechadas hoje ({{ $closed->count() }})</strong></summary>
@foreach($closed as $order)<div class="statusrow"><div><strong>{{ $order->number() }}</strong> {{ $order->customer_name }}<div class="muted">{{ $order->pickup_at->format('H:i') }} · {{ \App\Models\Order::euros($order->total_cents) }}</div></div><span class="badge {{ $order->tone() }}">{{ $order->label() }}</span></div>@endforeach</details>@endif
