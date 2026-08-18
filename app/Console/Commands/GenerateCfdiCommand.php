<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Cfdi\GenerateCfdi;
use App\Data\Cfdi\GenerationResult;
use App\Exceptions\CfdiException;
use App\Services\Cfdi\DecimalFormatter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Validation\ValidationException;
use Throwable;

#[Signature('cfdi:generate
    {input? : Ruta JSON relativa al disco configurado}
    {--output= : Ruta XML relativa al disco configurado}
    {--date= : Fecha de emisión AAAA-MM-DDThh:mm:ss}')]
#[Description('Genera un CFDI 4.0 desde JSON y lo valida contra el XSD oficial')]
final class GenerateCfdiCommand extends Command
{
    public function handle(GenerateCfdi $action, ConfigRepository $config): int
    {
        $exitCode = self::FAILURE;

        try {
            $result = $action->execute(
                $this->stringArgument('input', $config->get('cfdi.input')),
                $this->stringOption('output', $config->get('cfdi.output')),
                $this->nullableStringOption('date'),
            );
            $exitCode = $this->renderGenerationResult($result);
        } catch (ValidationException $exception) {
            $this->renderInputValidationErrors($exception);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());
        }

        return $exitCode;
    }

    private function renderGenerationResult(GenerationResult $result): int
    {
        $this->components->info(sprintf('XML generado: %s', $result->outputPath));
        $this->table(
            ['Concepto', 'Importe', 'IVA'],
            array_map(
                static fn ($item, int $index): array => [
                    (string) ($index + 1),
                    DecimalFormatter::currency($item->amount),
                    DecimalFormatter::sixDecimals($item->vatAmount),
                ],
                $result->calculation->lineItems,
                array_keys($result->calculation->lineItems),
            ),
        );
        $this->line('Subtotal: '.DecimalFormatter::currency($result->calculation->subtotal));
        $this->line('IVA trasladado: '.DecimalFormatter::currency($result->calculation->transferredTaxTotal));
        $this->line('Total: '.DecimalFormatter::currency($result->calculation->total));

        if ($result->validation->isValid) {
            $this->components->info('Validación XSD: VÁLIDO');

            return self::SUCCESS;
        }

        $this->components->error('Validación XSD: NO VÁLIDO');
        foreach ($result->validation->errors as $error) {
            $this->line((string) $error);
        }

        return 2;
    }

    private function renderInputValidationErrors(ValidationException $exception): void
    {
        $this->components->error('Los datos de entrada no son válidos.');
        foreach ($exception->errors() as $messages) {
            foreach ($messages as $message) {
                $this->line('  - '.$message);
            }
        }
    }

    private function stringArgument(string $name, mixed $default): string
    {
        $value = $this->argument($name) ?? $default;

        return is_string($value) && $value !== ''
            ? $value
            : throw CfdiException::invalidArgument($name);
    }

    private function stringOption(string $name, mixed $default): string
    {
        $value = $this->option($name) ?? $default;

        return is_string($value) && $value !== ''
            ? $value
            : throw CfdiException::invalidOption($name);
    }

    private function nullableStringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
