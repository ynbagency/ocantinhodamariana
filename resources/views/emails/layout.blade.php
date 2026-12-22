@php($facts=app(\App\Domain\Restaurant\RestaurantFacts::class)->all())
<!doctype html><html lang="pt-PT"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#F2F3F5;font:16px/1.5 'Segoe UI',Arial,sans-serif;color:#231B17">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border-radius:20px"><tr><td style="padding:32px 28px">
<p style="margin:0 0 20px;font-weight:600;color:#A61E3D">{{ $facts['name'] ?? 'O Cantinho da Mariana' }}</p>
<h1 style="margin:0 0 16px;font:400 28px/1.15 Georgia,serif">@yield('heading')</h1>
@yield('content')
<p style="margin:28px 0"><a href="{{ $url }}" style="display:inline-block;padding:14px 26px;border-radius:999px;background:#A61E3D;color:#FFFFFF;text-decoration:none;font-weight:600">@yield('button')</a></p>
<p style="margin:0 0 8px;font-size:14px;color:#4F4540">Se o botão não funcionar, copie este endereço para o navegador:<br><span style="word-break:break-all">{{ $url }}</span></p>
<hr style="border:0;border-top:1px solid #E6DCD4;margin:24px 0">
<p style="margin:0;font-size:14px;color:#4F4540">@yield('footer')</p>
</td></tr></table>
<p style="max-width:560px;margin:16px auto 0;font-size:13px;color:#4F4540">{{ collect([$facts['address']??null,$facts['phone']??null])->filter()->implode(' · ') }}</p>
</td></tr></table></body></html>
