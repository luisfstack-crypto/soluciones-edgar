@extends('emails.layout')

@section('title', 'Tu trámite está listo - Soluciones Edgar')

@section('content')
    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td bgcolor="#dcfce7" style="padding: 6px 12px; background-color: #dcfce7; border-radius: 20px; color: #166534; font-size: 14px; font-weight: bold; line-height: 20px;">Completado</td>
        </tr>
    </table>
    <h1 style="margin: 16px 0 20px; color: #0f172a; font-size: 24px; line-height: 1.3; font-weight: bold;">¡Tu resultado está listo!</h1>
    <p style="margin: 0 0 16px;">Hola <strong>{{ $order->user->name }}</strong>,</p>
    <p style="margin: 0 0 16px;">Nos complace informarte que tu solicitud de <strong style="color: #4338ca;">{{ $order->service->name }}</strong> ha sido procesada exitosamente por nuestro equipo.</p>

    <p style="margin: 0 0 20px;"><strong>¿Qué sigue?</strong><br>
    Adjunto a este correo encontrarás un archivo <strong style="color: #4338ca;">PDF</strong> con el resultado oficial de tu trámite. Por favor descárgalo y consérvalo.</p>

    @if($order->admin_notes)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; table-layout: fixed;">
            <tr>
                <td bgcolor="#eef2ff" style="padding: 16px; background-color: #eef2ff; border-left: 4px solid #4338ca; color: #334155; overflow-wrap: break-word;">
                    <p style="margin: 0 0 8px; color: #4338ca; font-weight: bold;">Nota del Administrador:</p>
                    <p style="margin: 0;">{{ $order->admin_notes }}</p>
                </td>
            </tr>
            <tr>
                <td height="20" style="height: 20px; font-size: 0; line-height: 0;">&nbsp;</td>
            </tr>
        </table>
    @endif

    <p style="margin: 0 0 24px;">También puedes consultar el historial y descargar copias adicionales desde tu panel:</p>
    @include('emails.components.button', ['href' => url('/app'), 'label' => 'Ir a Mis Trámites'])
@endsection

@section('footer')
    <p style="margin: 0 0 8px;">Gracias por confiar en nuestros servicios digitales.</p>
    <p style="margin: 0;">&copy; {{ date('Y') }} Soluciones Edgar. Tecnología Digital a tu Alcance.</p>
@endsection
