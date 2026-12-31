<?php

namespace App\Notifications;

use App\Services\DocMxErrorSanitizer;
use Filament\Notifications\Notification;

final class ClientSafeFilamentNotification extends Notification
{
    public static function fromArray(array $data): static
    {
        $message = parent::fromArray($data);

        if (in_array($message->getTitle(), ['Pedido Rechazado', 'Pedido Rechazado y Reembolsado'], true)
            && preg_match('/\A(Tu pedido de .*? (?:ha sido rechazado\.|no pudo ser completado\. Hemos reembolsado \$[\d.]+ a tu cuenta\.)) Motivo: (.*)\z/s', $message->getBody() ?? '', $parts)) {
            $message->body($parts[1] . ' Motivo: ' . DocMxErrorSanitizer::rejectionReason($parts[2]));
        }

        return $message;
    }
}
