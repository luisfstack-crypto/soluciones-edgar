@extends('emails.layout')

@section('title', 'Verifica tu Correo - Soluciones Edgar')

@section('content')
    <p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#0369a1;">Confirmación de cuenta</p>
    <h1 style="margin:0 0 20px;color:#0f172a;font-size:28px;line-height:1.25;font-weight:bold;">Verifica tu correo</h1>
    <p style="margin:0 0 16px;">Hola <strong>{{ $user->name }}</strong>, gracias por registrarte en Soluciones Edgar.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f8fafc" style="width:100%;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
        <tr><td style="padding:16px 18px;">
            <p style="margin:0 0 6px;font-weight:bold;color:#0f172a;">Confirma tu dirección de correo</p>
            <p style="margin:0;font-size:14px;line-height:1.6;color:#475569;">Podrás acceder a tus servicios digitales y recibir los documentos de tus solicitudes.</p>
        </td></tr>
    </table>
    <p style="margin:20px 0 16px;">Selecciona el siguiente botón para verificar tu cuenta.</p>
    @include('emails.components.button', ['href' => $url, 'label' => 'Verificar mi correo'])
    @include('emails.components.action-link', ['url' => $url])
@endsection

@section('footer')
    <p style="margin:0 0 8px;">Si no creaste esta cuenta, puedes ignorar este mensaje de forma segura.</p>
    <p style="margin:0;">&copy; {{ date('Y') }} Soluciones Edgar. Todos los derechos reservados.</p>
@endsection
