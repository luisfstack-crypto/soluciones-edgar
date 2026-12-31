<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderRejected extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu trámite fue rechazado - Soluciones Edgar');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.rejected');
    }
}
