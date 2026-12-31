@extends('emails.layout')

@section('title', 'Tu trámite fue rechazado - Soluciones Edgar')

@section('content')
    <h1 style="margin:16px 0 20px;color:#0f172a;font-size:28px;">Tu trámite fue rechazado</h1>
    <p>Hola {{ $order->user->name }}, no pudimos completar tu solicitud de {{ $order->service->name }}.</p>
    <p><strong>Motivo del rechazo</strong></p>
    <p>{{ $order->client_notes }}</p>
    @include('emails.components.button', ['href' => url('/app/orders'), 'label' => 'Ver mis trámites'])
@endsection
