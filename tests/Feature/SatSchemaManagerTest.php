<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Cfdi\SatSchemaManager;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class SatSchemaManagerTest extends TestCase
{
    public function test_it_downloads_xsds_with_http_client_and_stores_them_with_storage(): void
    {
        Storage::fake('cfdi-schema-test');
        Config::set('cfdi.disk', 'cfdi-schema-test');
        Config::set('cfdi.schemas.official_directory', 'schemas/official');
        Config::set('cfdi.schemas.sources', [
            'cfdv40.xsd' => 'https://sat.example.test/cfdv40.xsd',
        ]);
        Http::fake([
            'sat.example.test/*' => Http::response(
                '<?xml version="1.0"?><xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema"/>',
            ),
        ]);

        $hashes = $this->app->make(SatSchemaManager::class)->install(force: true);

        Storage::disk('cfdi-schema-test')->assertExists('schemas/official/cfdv40.xsd');
        self::assertArrayHasKey('cfdv40.xsd', $hashes);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $hashes['cfdv40.xsd']);
        Http::assertSentCount(1);
    }
}
