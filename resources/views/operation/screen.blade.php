@extends('operation.layout')
@section('title',$screen->name.' — Ecrãs')
@section('shell','shell')
@section('content')
@php([$text,$class]=$screen->healthLabel())
@php($t=$screen->meta['telemetry']??[])
<header class="topbar"><div><p class="brand">ECRÃ</p><h1>{{ $screen->name }}</h1></div><a class="btn" href="{{ route('operation.screens') }}">Voltar</a></header>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif

@if(session('device_config'))
<section class="card" aria-labelledby="cfg" style="border-color:var(--warn)">
  <h2 id="cfg">Configuração do Raspberry Pi</h2>
  <p>Copie este conteúdo para <code>/etc/cantinho/device.json</code> no Raspberry Pi. <strong>Não volta a ser mostrado</strong>; se o perder, gere um novo código.</p>
  <pre id="device-config" style="white-space:pre-wrap;overflow-wrap:anywhere;background:var(--cream);padding:14px;border-radius:12px;font-size:14px">{{ session('device_config') }}</pre>
  <button class="btn soft" type="button" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('device-config').textContent).then(()=>this.textContent='Copiado')">Copiar configuração</button>
</section>
@endif

<section class="card" aria-labelledby="estado">
  <div class="topbar"><h2 id="estado">Estado</h2><span class="badge {{ $screen->enabled?$class:'' }}"><span class="dot"></span>{{ $screen->enabled?$text:'Desativado' }}</span></div>
  @if($screen->health()==='offline' && $screen->enabled)
  <div class="alert" role="status"><strong>O que fazer</strong><ol style="margin:8px 0 0;padding-left:20px">
    <li>Confirme que a televisão e o Raspberry Pi estão ligados à corrente.</li>
    <li>Desligue o Raspberry Pi da corrente, espere 10 segundos e volte a ligar.</li>
    <li>Confirme que a internet do restaurante funciona noutro aparelho.</li>
    <li>Se continuar sem ligação, contacte o apoio técnico.</li></ol>
    <p class="muted" style="margin-top:8px">Enquanto não houver ligação, a televisão continua a mostrar o último conteúdo guardado.</p></div>
  @elseif($screen->health()==='stale')
  <div class="alert" role="status">A televisão está ligada mas ainda não descarregou a versão mais recente{{ ($screen->meta['pinned_version']??null) ? ' — está fixada numa versão anterior pelo apoio técnico' : '' }}.</div>
  @endif
  <div class="statusrow"><span>Último contacto</span><span>{{ $screen->last_seen_at?->diffForHumans() ?? 'Nunca' }}</span></div>
  <div class="statusrow"><span>Última sincronização</span><span>{{ $screen->last_sync_at?->diffForHumans() ?? '—' }}</span></div>
  @if($screen->last_error)<div class="statusrow"><span>Último erro</span><span class="muted" style="max-width:60%;text-align:right;overflow-wrap:anywhere">{{ $screen->last_error }}</span></div>@endif
</section>

<section class="card" aria-labelledby="tec">
  <h2 id="tec">Detalhe técnico</h2>
  <div class="statusrow"><span>Identificador</span><code style="overflow-wrap:anywhere">{{ $screen->device_id }}</code></div>
  <div class="statusrow"><span>Versão do agente</span><span>{{ $screen->player_version ?? '—' }}</span></div>
  <div class="statusrow"><span>Conteúdo em exibição</span><code>{{ $screen->content_version ? \Illuminate\Support\Str::limit($screen->content_version,22) : '—' }}</code></div>
  <div class="statusrow"><span>Conteúdo esperado</span><code>{{ isset($screen->meta['expected_version']) ? \Illuminate\Support\Str::limit($screen->meta['expected_version'],22) : '—' }}</code></div>
  @if($screen->meta['pinned_version']??null)<div class="statusrow"><span>Versão fixada (rollback)</span><code>{{ \Illuminate\Support\Str::limit($screen->meta['pinned_version'],22) }}</code></div>@endif
  @if($t)
  <div class="statusrow"><span>Rede</span><span>{{ $t['hostname'] ?? '—' }}@isset($t['ip']) · {{ $t['ip'] }}@endisset</span></div>
  @isset($t['disk_free_mb'])<div class="statusrow"><span>Disco livre</span><span>{{ number_format($t['disk_free_mb']/1024,1,',','') }} GB @isset($t['disk_total_mb'])de {{ number_format($t['disk_total_mb']/1024,0,',','') }} GB @endisset</span></div>@endisset
  @isset($t['temperature_c'])<div class="statusrow"><span>Temperatura</span><span>{{ number_format($t['temperature_c'],0) }} °C</span></div>@endisset
  @isset($t['uptime_s'])<div class="statusrow"><span>Ligado desde</span><span>{{ now()->subSeconds($t['uptime_s'])->diffForHumans() }}</span></div>@endisset
  @else
  <p class="muted" style="margin-top:12px">Disco, temperatura e rede aparecem quando o Raspberry Pi tiver o agente 1.3 ou mais recente.</p>
  @endif
</section>

<section class="grid grid2">
  <form method="post" action="{{ route('operation.screens.rotate',$screen) }}">@csrf<button class="btn full">Gerar novo código de acesso</button></form>
  <form method="post" action="{{ route('operation.screens.toggle',$screen) }}">@csrf<button class="btn full">{{ $screen->enabled?'Desativar ecrã':'Ativar ecrã' }}</button></form>
</section>
<p class="muted">Gerar um novo código desliga o anterior: o Raspberry Pi só volta a sincronizar depois de receber a nova configuração.</p>
@endsection
