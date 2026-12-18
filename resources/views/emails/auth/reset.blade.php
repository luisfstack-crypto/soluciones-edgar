@extends('emails.layout')

@section('title', 'Restablecer Contraseña - Soluciones Edgar')

@section('content')
    <h1 style="margin: 0 0 20px; color: #0f172a; font-size: 24px; line-height: 1.3; font-weight: bold;">Restablecer Contraseña</h1>
    <p style="margin: 0 0 16px;">Hola <strong>{{ $notifiable->name }}</strong>,</p>
    <p style="margin: 0 0 24px;">Recibiste este correo electrónico porque nos solicitaste restablecer la contraseña de tu cuenta en <strong style="color: #0369a1;">Soluciones Edgar</strong>.</p>

    @include('emails.components.button', ['href' => $url, 'label' => 'Restablecer Contraseña'])

    <p style="margin: 24px 0 0;">Este enlace para restablecer la contraseña caducará en 60 minutos.</p>

    @include('emails.components.action-link', ['url' => $url])
@endsection

@section('footer')
    <p style="margin: 0 0 8px;">Si no solicitaste un restablecimiento de contraseña, puedes ignorar este mensaje de forma segura.</p>
    <p style="margin: 0;">&copy; {{ date('Y') }} Soluciones Edgar. Tecnología Digital a tu Alcance.</p>
@endsection
