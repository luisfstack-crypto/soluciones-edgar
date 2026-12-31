@extends('emails.layout')

@section('title', 'Tu trámite está listo - Soluciones Edgar')

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
        <tr><td bgcolor="#dcfce7" style="padding:6px 12px;background-color:#dcfce7;border-radius:20px;color:#166534;font-size:14px;font-weight:bold;line-height:20px;">Completado</td></tr>
    </table>
    <h1 style="margin:16px 0 20px;color:#0f172a;font-size:28px;line-height:1.25;font-weight:bold;">Tu resultado está listo</h1>
    <p style="margin:0 0 16px;">Hola <strong>{{ $order->user->name }}</strong>, tu solicitud ha sido procesada.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f8fafc" style="width:100%;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
        <tr><td style="padding:16px 18px;border-bottom:1px solid #e2e8f0;">
            <p style="margin:0 0 4px;font-size:13px;color:#475569;">Servicio solicitado</p>
            <p style="margin:0;font-size:18px;font-weight:bold;color:#0f172a;">{{ $order->service->name }}</p>
        </td></tr>
        <tr><td style="padding:16px 18px;">
            <p style="margin:0 0 4px;font-weight:bold;color:#0f172a;">Documento PDF adjunto</p>
            <p style="margin:0;font-size:14px;color:#475569;">Descarga el resultado oficial de tu trámite y consérvalo.</p>
        </td></tr>
    </table>
    @if($order->client_notes)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;">
            <tr><td height="16" style="height:16px;font-size:0;line-height:0;">&nbsp;</td></tr>
            <tr><td bgcolor="#eef2ff" style="padding:16px;border-left:4px solid #4338ca;color:#334155;word-wrap:break-word;">
                <p style="margin:0 0 8px;color:#4338ca;font-weight:bold;">Nota del administrador</p>
                <p style="margin:0;">{{ $order->client_notes }}</p>
            </td></tr>
        </table>
    @endif
    <p style="margin:20px 0 16px;">También puedes consultar el historial y descargar copias adicionales desde tu panel.</p>
    @include('emails.components.button', ['href' => url('/app'), 'label' => 'Ir a mis trámites'])
@endsection

@section('footer')
    <p style="margin:0 0 8px;">Gracias por confiar en nuestros servicios digitales.</p>
    <p style="margin:0;">&copy; {{ date('Y') }} Soluciones Edgar.</p>
@endsection
