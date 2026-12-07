<!doctype html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">
<link rel="icon" href="/assets/icons/icon-192.png" type="image/png" sizes="192x192">
<link rel="stylesheet" href="/app.css"><link rel="stylesheet" href="/operation.css"><title>Entrar · O Cantinho da Mariana</title></head>
<body class="operation-body" style="padding-bottom:0">
<main class="login-page"><div class="card">
 <div style="text-align:center"><span class="op-logo"><img src="/assets/logo-ink.png" alt="O Cantinho da Mariana" width="93" height="64"></span></div>
 <h1>Bom dia.</h1>
 <p class="lead muted">Entre para atualizar os pratos e publicar.</p>
 @if($errors->any())<p class="alert error" role="alert">{{ $errors->first() }}</p>@endif
 <form method="post" action="{{ route('login.store') }}">@csrf
  <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
  <label>Palavra-passe<input type="password" name="password" autocomplete="current-password" required></label>
  <label class="check" style="display:flex;flex-direction:row;gap:12px;align-items:center;font-weight:400;min-height:44px"><input style="width:22px;height:22px;margin:0" type="checkbox" name="remember" value="1">Manter sessão iniciada neste dispositivo</label>
  <button class="btn primary full" type="submit">Entrar</button>
 </form>
</div></main>
</body></html>
