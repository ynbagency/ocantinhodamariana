@extends('emails.layout')
@section('heading','Nova palavra-passe')
@section('content')<p style="margin:0 0 12px">Recebemos um pedido para definir uma nova palavra-passe para a sua conta do backoffice.</p><p style="margin:0">A ligação é válida durante <strong>{{ config('auth.passwords.users.expire') }} minutos</strong> e só pode ser usada uma vez.</p>@endsection
@section('button','Definir nova palavra-passe')
@section('footer','Não foi você? Ignore este email. A sua palavra-passe atual continua a funcionar.')
