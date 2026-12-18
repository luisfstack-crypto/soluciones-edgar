@extends('emails.layout')

@section('title', 'Verifica tu Correo - Soluciones Edgar')

@section('content')
    <h1 style="margin: 0 0 20px; color: #0f172a; font-size: 24px; line-height: 1.3; font-weight: bold;">Confirmación de Cuenta</h1>
    <p style="margin: 0 0 16px;">Hola <strong>{{ $user->name }}</strong>,</p>
    <p style="margin: 0 0 16px;">Gracias por registrarte en Soluciones Edgar. Estamos emocionados de tenerte con nosotros.</p>
    <p style="margin: 0 0 24px;">Para garantizar la seguridad de tu cuenta y acceder a todos nuestros servicios digitales, por favor verifica tu dirección de correo electrónico haciendo clic en el siguiente enlace:</p>

    @include('emails.components.button', ['href' => $url, 'label' => 'Verificar Mi Correo'])

    @include('emails.components.action-link', ['url' => $url])
@endsection

@section('footer')
    <p style="margin: 0 0 8px;">Si no creaste esta cuenta, puedes ignorar este mensaje de forma segura.</p>
    <p style="margin: 0;">&copy; {{ date('Y') }} Soluciones Edgar. Todos los derechos reservados.</p>
@endsection
