@extends('emails.layout')

@section('title', 'Restablecer Contraseña - Soluciones Edgar')

@section('content')
    <p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#0369a1;">Seguridad de tu cuenta</p>
    <h1 style="margin:0 0 20px;color:#0f172a;font-size:28px;line-height:1.25;font-weight:bold;">Restablecer contraseña</h1>
    <p style="margin:0 0 16px;">Hola <strong>{{ $notifiable->name }}</strong>, recibimos una solicitud para elegir una nueva contraseña en tu cuenta de Soluciones Edgar.</p>
    <p style="margin:0 0 24px;">Usa el siguiente botón para continuar.</p>
    @include('emails.components.button', ['href' => $url, 'label' => 'Restablecer contraseña'])
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
        <tr><td height="20" style="height:20px;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td bgcolor="#f8fafc" style="padding:14px 16px;background-color:#f8fafc;border:1px solid #e2e8f0;color:#334155;font-size:14px;line-height:1.6;">
            <strong style="color:#0f172a;">Vigencia del enlace</strong><br>Caducará en 60 minutos.
        </td></tr>
    </table>
    @include('emails.components.action-link', ['url' => $url])
@endsection

@section('footer')
    <p style="margin:0 0 8px;">Si no solicitaste un restablecimiento de contraseña, puedes ignorar este mensaje de forma segura.</p>
    <p style="margin:0;">&copy; {{ date('Y') }} Soluciones Edgar.</p>
@endsection
