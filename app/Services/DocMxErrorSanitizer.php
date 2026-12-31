<?php

namespace App\Services;

final class DocMxErrorSanitizer
{
    private const FALLBACK = 'No fue posible completar el trámite con los datos proporcionados. Verifica tu información e intenta nuevamente o contacta a soporte.';

    public static function rejectionReason(?string $message): string
    {
        return self::sanitize($message) ?? self::FALLBACK;
    }

    public static function sanitize(?string $message): ?string
    {
        $reason = trim($message ?? '');
        $reason = preg_replace('/\A(?:error\h+)?docmx\h*:\h*/iu', '', $reason) ?? '';
        $reason = preg_replace('/\Abot\h+[^:\r\n]+:\h*/iu', '', $reason) ?? '';

        if (preg_match('/\A(?:«([^»]+)»|“([^”]+)”|‘([^’]+)’|"([^"]+)"|\x27([^\x27]+)\x27)(?=\h*(?:[-–—]|\(|\z))/u', $reason, $quotes)) {
            $reason = end($quotes);
        } else {
            $reason = preg_replace('/\h*\([\w.-]*worker\)\h*\z/iu', '', $reason) ?? '';
            $reason = preg_replace('/\h*[-–—]\h*fallada\h+sola\.?\h*\z/iu', '', $reason) ?? '';
        }

        $reason = trim($reason);

        if (mb_strlen($reason) > 240
            || ! preg_match('/\A\p{L}[\p{L}\p{M}\p{N} ,.:;!?¿¡()\x27"«»“”–—-]*\z/u', $reason)
            || preg_match('/
                docmx | (?:worker|exception|error)\b | \bfallada\h+sola\b
                | \b(?:bot|https?\d*|www|json|curl|timeout|timed\h+out|tiempo\h+de\h+espera|traceback|stack|payload|api|gateway|server|sqlstate|failed|failure|fatal|undefined|status|php|python)\b
                | \b[1-5][0-9]{2}\b | [\p{L}\d-]+\.\p{L}{2,}\b
            /iux', $reason)
            || ! preg_match('/
                \b(?:sin|el|la|los|las|del|de|una|tu|tus|datos|falta|faltan|verifica|revisa|ingresa|trámite|documento)\b
                | \b(?:inválid[oa]s?|incorrect[oa]s?|insuficientes?|vencid[oa]s?|encontrad[oa]s?|registrad[oa]s?)\b
            /iux', $reason)) {
            return null;
        }

        return $reason;
    }
}
