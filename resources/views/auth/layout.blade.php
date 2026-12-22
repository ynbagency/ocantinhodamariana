<!doctype html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer">
<link rel="icon" href="/assets/icons/icon-192.png" type="image/png" sizes="192x192">
<link rel="stylesheet" href="/app.css"><link rel="stylesheet" href="/operation.css"><title>@yield('title') · O Cantinho da Mariana</title></head>
<body class="operation-body" style="padding-bottom:0">
<main class="login-page"><div class="card">
 <div style="text-align:center"><span class="op-logo"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana" width="93" height="64"></span></div>
 <h1>@yield('heading')</h1>
 @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
 @if($errors->any())<p class="alert error" role="alert">{{ $errors->first() }}</p>@endif
 @yield('content')
</div></main>
</body></html>
