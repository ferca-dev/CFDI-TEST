<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Cfdi\SatSchemaManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('cfdi:schemas {--force : Descarga nuevamente todos los esquemas}')]
#[Description('Descarga los XSD oficiales del SAT mediante Laravel HTTP Client')]
final class UpdateSatSchemasCommand extends Command
{
    public function handle(SatSchemaManager $schemas): int
    {
        try {
            $hashes = $schemas->install((bool) $this->option('force'));
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $sources = $schemas->sources();
        $rows = [];
        foreach ($hashes as $fileName => $hash) {
            $rows[] = [$fileName, $hash, $sources[$fileName]];
        }
        $this->table(['Archivo', 'SHA-256', 'Fuente oficial'], $rows);
        $this->components->info('Esquemas del SAT disponibles localmente.');

        return self::SUCCESS;
    }
}
