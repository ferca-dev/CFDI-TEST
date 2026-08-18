<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Cfdi\GenerateCfdi;
use App\Services\Cfdi\CfdiXmlGenerator;
use App\Services\Cfdi\XsdValidator;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CfdiXmlGenerationTest extends TestCase
{
    private const string OUTPUT_PATH = 'cfdi/output/test-generation.xml';

    protected function tearDown(): void
    {
        Storage::disk('local')->delete(self::OUTPUT_PATH);

        parent::tearDown();
    }

    public function test_it_builds_the_required_cfdi_structure_and_passes_the_official_xsd(): void
    {
        $result = $this->app->make(GenerateCfdi::class)->execute(
            'cfdi/input.json',
            self::OUTPUT_PATH,
            '2026-08-15T12:00:00',
        );

        self::assertTrue($result->validation->isValid);
        self::assertSame([], $result->validation->errors);
        Storage::disk('local')->assertExists(self::OUTPUT_PATH);
        Storage::disk('local')->assertExists('cfdi/schemas/cache/catCFDI.xsd');
        Storage::disk('local')->assertExists('cfdi/schemas/cache/tdCFDI.xsd');
        self::assertStringNotContainsString(
            'file://',
            Storage::disk('local')->get('cfdi/schemas/cache/cfdv40.xsd'),
        );

        $document = new DOMDocument;
        self::assertTrue($document->loadXML(Storage::disk('local')->get(self::OUTPUT_PATH)));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('cfdi', CfdiXmlGenerator::CFDI_NAMESPACE);

        self::assertSame(1, $xpath->query('/cfdi:Comprobante/cfdi:Emisor')?->length);
        self::assertSame(1, $xpath->query('/cfdi:Comprobante/cfdi:Receptor')?->length);
        self::assertSame(3, $xpath->query('/cfdi:Comprobante/cfdi:Conceptos/cfdi:Concepto')?->length);
        self::assertSame(3, $xpath->query('//cfdi:Concepto/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado')?->length);
        self::assertSame(1, $xpath->query('/cfdi:Comprobante/cfdi:Impuestos/cfdi:Traslados/cfdi:Traslado')?->length);

        $root = $document->documentElement;
        self::assertNotNull($root);
        self::assertSame('8026.46', $root->getAttribute('SubTotal'));
        self::assertSame('9310.69', $root->getAttribute('Total'));
        self::assertSame('2026-08-15T12:00:00', $root->getAttribute('Fecha'));
    }

    public function test_it_exposes_xsd_diagnostics_for_an_invalid_cfdi(): void
    {
        $this->app->make(GenerateCfdi::class)->execute(
            'cfdi/input.json',
            self::OUTPUT_PATH,
            '2026-08-15T12:00:00',
        );

        $document = new DOMDocument;
        self::assertTrue($document->loadXML(Storage::disk('local')->get(self::OUTPUT_PATH)));
        $document->documentElement?->removeAttribute('Fecha');

        $validation = $this->app->make(XsdValidator::class)->validateDocument($document);

        self::assertFalse($validation->isValid);
        self::assertNotEmpty($validation->errors);
        self::assertStringContainsString('Fecha', $validation->errors[0]->message);
    }
}
