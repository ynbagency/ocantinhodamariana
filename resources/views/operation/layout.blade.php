@php
 $user=auth()->user();
 // Main areas. Technical and owner pages only for admins (MASTER_SPEC §20).
 $main=[
  'dashboard'=>['Início','cafetaria'],
  'edit'=>['Pratos de hoje','juices'],
  'catalogue'=>['Carta','grelhados'],
  'loyalty'=>['Clientes','sobremesas'],
  'editorial'=>['Conteúdos da TV','vinho'],
  'media'=>['Fotografias','pastelaria'],
 ];
 $admin=$user?->isAdmin()?['settings'=>['Definições','espirituosas'],'screens'=>['Ecrãs','water'],'audit'=>['Registo de atividade','cerveja']]:[];
 $isOn=fn($key)=>request()->routeIs('operation.'.$key,'operation.'.$key.'.*');
 $tabs=['dashboard','edit','catalogue','loyalty'];
 $more=array_diff_key($main+$admin,array_flip($tabs));
 $moreOn=collect(array_keys($more))->contains(fn($k)=>$isOn($k));
 $initials=$user?collect(preg_split('/\s+/',trim($user->name)))->filter()->take(2)->map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)))->implode(''):'';
@endphp
<!doctype html><html lang="pt-PT"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#F2F3F5">
<link rel="icon" href="/assets/icons/icon-192.png" type="image/png" sizes="192x192">
<link rel="stylesheet" href="/app.css"><link rel="stylesheet" href="/operation.css"><title>@yield('title','Operação') · O Cantinho da Mariana</title>
</head><body class="operation-body">
<a class="skip-link" href="#conteudo">Saltar para o conteúdo</a>
<div class="op-frame">
<aside class="op-side" aria-label="Navegação">
 <a class="op-logo" href="{{ route('operation.dashboard') }}"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana — início" width="80" height="55"></a>
 <nav aria-label="Operação">
  @foreach($main as $key=>[$label,$icon])<a href="{{ route('operation.'.$key) }}" @if($isOn($key)) aria-current="page" @endif><i class="ico" style="--i:url(/assets/{{ $icon }}.svg)" aria-hidden="true"></i>{{ $label }}</a>@endforeach
  @if($admin)<p class="op-grp">Administração</p>@foreach($admin as $key=>[$label,$icon])<a href="{{ route('operation.'.$key) }}" @if($isOn($key)) aria-current="page" @endif><i class="ico" style="--i:url(/assets/{{ $icon }}.svg)" aria-hidden="true"></i>{{ $label }}</a>@endforeach @endif
 </nav>
 <div class="op-user"><span class="av" aria-hidden="true">{{ $initials }}</span><span class="grow"><b>{{ $user?->name }}</b><small>{{ $user?->isAdmin()?'Administração':'Operação' }}</small></span><form method="post" action="{{ route('logout') }}">@csrf<button class="btn sm ghost">Sair</button></form></div>
</aside>
<div class="op-col">
<header class="operation-header"><a class="op-logo" href="{{ route('operation.dashboard') }}"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana — início" width="58" height="40"></a><span class="av" title="{{ $user?->name }}" aria-hidden="true">{{ $initials }}</span><form method="post" action="{{ route('logout') }}">@csrf<button class="btn sm ghost">Sair</button></form></header>
<main id="conteudo" class="@yield('shell','app-shell')">@yield('content')</main>
</div>
</div>
<nav class="operation-nav" aria-label="Operação">
 @foreach($tabs as $key)<a href="{{ route('operation.'.$key) }}" @if($isOn($key)) aria-current="page" @endif><i class="ico" style="--i:url(/assets/{{ $main[$key][1] }}.svg)" aria-hidden="true"></i>{{ $key==='edit'?'Hoje':$main[$key][0] }}</a>@endforeach
 <details class="op-more">
  <summary @if($moreOn) aria-current="page" @endif><i class="ico" style="--i:url(/assets/decoration-white.svg)" aria-hidden="true"></i>Mais</summary>
  <div class="op-sheet">@foreach($more as $key=>[$label,$icon])<a href="{{ route('operation.'.$key) }}" @if($isOn($key)) aria-current="page" @endif><i class="ico" style="--i:url(/assets/{{ $icon }}.svg)" aria-hidden="true"></i>{{ $label }}</a>@endforeach</div>
 </details>
</nav>
</body></html>
