@extends('emails.layout')

@section('title', 'Bienvenido a Soluciones Edgar')

@section('content')
    <h1 style="margin: 0 0 20px; color: #0f172a; font-size: 24px; line-height: 1.3; font-weight: bold;">¡Bienvenido, {{ $user->name }}!</h1>
    <p style="margin: 0 0 16px;">Estamos emocionados de que te hayas unido a <strong style="color: #0369a1;">Soluciones Edgar</strong>. Tu cuenta ha sido creada exitosamente.</p>
    <p style="margin: 0 0 16px;">Ahora puedes acceder a nuestra plataforma para solicitar trámites, gestionar tus servicios y mucho más.</p>
    <p style="margin: 0 0 24px;">Si tienes alguna pregunta, nuestro equipo de soporte está listo para ayudarte.</p>

    @include('emails.components.button', ['href' => url('/app/login'), 'label' => 'Ir a mi Cuenta'])
@endsection

@section('footer')
    <p style="margin: 0 0 8px;">Este es un correo automático, por favor no respondas directamente.</p>
    <p style="margin: 0;">&copy; {{ date('Y') }} Soluciones Edgar. Todos los derechos reservados.</p>
@endsection
