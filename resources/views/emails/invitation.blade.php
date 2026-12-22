@extends('emails.layout')
@section('heading','Junte-se à equipa do backoffice')
@section('content')<p style="margin:0 0 12px">{{ $inviter }} enviou-lhe um convite para o backoffice, com o papel <strong>{{ $role }}</strong>.</p><p style="margin:0">O convite é válido durante <strong>{{ \App\Models\UserInvitation::VALID_HOURS }} horas</strong> e só pode ser usado uma vez. Ao aceitar, escolhe a sua palavra-passe.</p>@endsection
@section('button','Aceitar convite')
@section('footer','Não esperava este convite? Ignore este email: nenhuma conta é criada sem a sua aceitação.')
