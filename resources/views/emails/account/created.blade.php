@extends('emails.layout')

@section('title', 'Bienvenido a Soluciones Edgar')

@section('content')
    <p style="margin:0 0 8px;font-size:14px;font-weight:bold;color:#0369a1;">Cuenta creada</p>
    <h1 style="margin:0 0 20px;color:#0f172a;font-size:28px;line-height:1.25;font-weight:bold;">¡Bienvenido, {{ $user->name }}!</h1>
    <p style="margin:0 0 20px;">Tu cuenta de Soluciones Edgar está lista. Desde tu panel puedes gestionar tus trámites y consultar tus documentos.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f8fafc" style="width:100%;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
        <tr><td style="padding:16px 18px;">
            <p style="margin:0 0 6px;font-size:16px;font-weight:bold;color:#0f172a;">Desde tu cuenta</p>
            <p style="margin:0;color:#475569;font-size:14px;line-height:1.6;">Consulta el catálogo de servicios, administra tu saldo, sigue tus pedidos y descarga el resultado de tus solicitudes.</p>
        </td></tr>
    </table>
    <p style="margin:20px 0 16px;">Si necesitas ayuda, puedes contactar a nuestro equipo desde tu panel.</p>
    @include('emails.components.button', ['href' => url('/app/login'), 'label' => 'Ir a mi cuenta'])
@endsection

@section('footer')
    <p style="margin:0 0 8px;">Este es un correo automático, por favor no respondas directamente.</p>
    <p style="margin:0;">&copy; {{ date('Y') }} Soluciones Edgar. Todos los derechos reservados.</p>
@endsection
