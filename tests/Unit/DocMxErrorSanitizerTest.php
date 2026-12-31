<?php

namespace Tests\Unit;

use App\Services\DocMxErrorSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DocMxErrorSanitizerTest extends TestCase
{
    #[DataProvider('providerMessages')]
    public function test_it_extracts_customer_reasons(string $message): void
    {
        self::assertSame('CFE no reconoce ese número de servicio.', DocMxErrorSanitizer::rejectionReason($message));
    }

    public static function providerMessages(): array
    {
        return [
            ['Error DocMX: Bot Actas Datos: «CFE no reconoce ese número de servicio.» — fallada sola (cfeDatosBotWorker)'],
            ['Error DOCMX: Bot Validación: "CFE no reconoce ese número de servicio." – revisión interna (lookupWorker)'],
            ["Bot Recibos: 'CFE no reconoce ese número de servicio.' - fallada sola (receiptsWorker)"],
            ['DocMX: “CFE no reconoce ese número de servicio.” (lookupWorker)'],
            ['Error DocMX: Bot Recibos: CFE no reconoce ese número de servicio. - fallada sola (validationWorker)'],
            ['CFE no reconoce ese número de servicio. (lookupWorker)'],
        ];
    }

    #[DataProvider('technicalMessages')]
    public function test_it_substitutes_a_generic_reason_for_unsafe_text(?string $message): void
    {
        self::assertSame(
            'No fue posible completar el trámite con los datos proporcionados. Verifica tu información e intenta nuevamente o contacta a soporte.',
            DocMxErrorSanitizer::rejectionReason($message),
        );
    }

    public static function technicalMessages(): array
    {
        return [
            [null],
            ['Error DocMX: Bot Recibos: «El servidor devolvió HTTP 500» — fallada sola'],
            ['Error DocMX: timeout'],
            ['El proveedor devolvió {"status": 429, "token": "secret"}'],
            ["Error DocMX: RuntimeException\nStack trace:\n#0 /var/www/worker.php(32)"],
            ['Error DocMX: “No se pudo conectar con DocMx.”'],
            ['Tu solicitud falló en lookupWorker.'],
            ['Consulta los detalles en https://example.test/trace'],
            ['Consulta los detalles en www.example.test'],
            ['El bot de recibos no respondió.'],
            ['El trámite quedó fallada sola.'],
            ['El proceso falló con código 502.'],
            ['No existe ningún detalle: InvalidArgumentException'],
        ];
    }
}
