<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\CfdiException;
use App\Services\Cfdi\SatSchemaManager;
use App\Services\Cfdi\XsdValidator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Throwable;

#[Signature('cfdi:validate {xml? : Ruta XML relativa al disco configurado}')]
#[Description('Valida un XML contra el XSD oficial de CFDI 4.0')]
final class ValidateCfdiCommand extends Command
{
    public function handle(
        FilesystemFactory $filesystems,
        ConfigRepository $config,
        SatSchemaManager $schemas,
        XsdValidator $validator,
    ): int {
        try {
            $diskName = $config->get('cfdi.disk');
            $defaultPath = $config->get('cfdi.output');
            $path = $this->argument('xml') ?? $defaultPath;
            if (! is_string($diskName) || ! is_string($path) || $path === '') {
                throw CfdiException::invalidStorageConfiguration();
            }

            $disk = $filesystems->disk($diskName);
            if (! $disk->exists($path)) {
                throw CfdiException::xmlFileNotFound($path);
            }

            $schemas->install();
            $result = $validator->validateXml($disk->get($path));
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($result->isValid) {
            $this->components->info('Validación XSD: VÁLIDO');

            return self::SUCCESS;
        }

        $this->components->error('Validación XSD: NO VÁLIDO');
        foreach ($result->errors as $error) {
            $this->line((string) $error);
        }

        return 2;
    }
}
