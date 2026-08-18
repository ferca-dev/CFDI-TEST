<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Cfdi\CfdiDataFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CfdiDataFactoryTest extends TestCase
{
    public function test_it_maps_the_valid_json_using_laravel_validation(): void
    {
        $data = $this->factory()->fromJson($this->inputJson());

        self::assertSame('KUAF', $data->invoice->series);
        self::assertSame('EKU9003173C9', $data->issuer->taxId);
        self::assertSame('CNC140828PQ4', $data->receiver->taxId);
        self::assertCount(3, $data->items);
        self::assertSame('0.160000', $data->items[0]->vatRate);
    }

    public function test_it_reports_json_validation_errors_in_spanish(): void
    {
        /** @var array<string, mixed> $input */
        $input = json_decode($this->inputJson(), true, 512, JSON_THROW_ON_ERROR);
        unset($input['receptor']['rfc']);

        try {
            $this->factory()->fromArray($input);
            self::fail('Se esperaba una excepción de validación.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('receptor.rfc', $exception->errors());
            self::assertSame(
                'El campo receptor.rfc es obligatorio.',
                $exception->errors()['receptor.rfc'][0],
            );
        }
    }

    public function test_it_reports_malformed_json_in_spanish(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('El JSON está mal formado');

        $this->factory()->fromJson('{"comprobante":');
    }

    private function factory(): CfdiDataFactory
    {
        return $this->app->make(CfdiDataFactory::class);
    }

    private function inputJson(): string
    {
        return Storage::disk('local')->get('cfdi/input.json');
    }
}
