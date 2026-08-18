<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use App\Exceptions\CfdiException;
use DOMDocument;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory as HttpFactory;

final readonly class SatSchemaManager
{
    public const string ROOT_SCHEMA = 'cfdv40.xsd';

    public function __construct(
        private HttpFactory $http,
        private FilesystemFactory $filesystems,
        private ConfigRepository $config,
    ) {}

    /** @return array<string, string> Archivo y hash SHA-256. */
    public function install(bool $force = false): array
    {
        $disk = $this->disk();
        $hashes = [];

        foreach ($this->sources() as $fileName => $url) {
            $target = $this->officialPath($fileName);
            if ($force || ! $disk->exists($target)) {
                $contents = $this->http
                    ->timeout(30)
                    ->retry(2, 250)
                    ->get($url)
                    ->throw()
                    ->body();

                $this->assertSchema($contents, $url);
                if (! $disk->put($target, $contents)) {
                    throw new CfdiException(sprintf('No se pudo guardar el esquema del SAT: %s', $target));
                }
            }

            $hashes[$fileName] = hash('sha256', $disk->get($target));
        }

        return $hashes;
    }

    public function prepareLocalRootSchema(): string
    {
        $this->assertInstalled();
        $disk = $this->disk();
        $contents = $disk->get($this->officialPath(self::ROOT_SCHEMA));

        $localImports = [
            'http://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd' => 'catCFDI.xsd',
            'https://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd' => 'catCFDI.xsd',
            'http://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd' => 'tdCFDI.xsd',
            'https://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd' => 'tdCFDI.xsd',
        ];

        $resolvedContents = str_replace(
            array_keys($localImports),
            array_values($localImports),
            $contents,
        );
        $cachePath = $this->requiredConfigString('cfdi.schemas.cache_root');
        $cacheDirectory = dirname($cachePath);
        foreach (['catCFDI.xsd', 'tdCFDI.xsd'] as $dependency) {
            $dependencyContents = $disk->get($this->officialPath($dependency));
            if (! $disk->put($cacheDirectory.'/'.$dependency, $dependencyContents)) {
                throw new CfdiException(sprintf('No se pudo preparar el esquema local: %s', $dependency));
            }
        }

        if (! $disk->put($cachePath, $resolvedContents)) {
            throw new CfdiException(sprintf('No se pudo guardar el esquema resuelto localmente: %s', $cachePath));
        }

        return $disk->path($cachePath);
    }

    /** @return array<string, string> */
    public function sources(): array
    {
        $sources = $this->config->get('cfdi.schemas.sources');
        if (! is_array($sources) || $sources === []) {
            throw new CfdiException('No están configuradas las fuentes de los esquemas del SAT.');
        }

        $normalized = [];
        foreach ($sources as $fileName => $url) {
            if (! is_string($fileName) || ! is_string($url) || $fileName === '' || $url === '') {
                throw new CfdiException('La configuración de esquemas del SAT no es válida.');
            }
            $normalized[$fileName] = $url;
        }

        return $normalized;
    }

    private function assertInstalled(): void
    {
        $disk = $this->disk();
        foreach (array_keys($this->sources()) as $fileName) {
            $path = $this->officialPath($fileName);
            if (! $disk->exists($path)) {
                throw new CfdiException(sprintf(
                    'Falta un esquema requerido del SAT: %s. Ejecuta php artisan cfdi:schemas.',
                    $path,
                ));
            }
        }
    }

    private function officialPath(string $fileName): string
    {
        return rtrim($this->requiredConfigString('cfdi.schemas.official_directory'), '/').'/'.$fileName;
    }

    private function disk(): Filesystem
    {
        return $this->filesystems->disk($this->requiredConfigString('cfdi.disk'));
    }

    private function requiredConfigString(string $key): string
    {
        $value = $this->config->get($key);
        if (! is_string($value) || $value === '') {
            throw new CfdiException(sprintf('Falta la configuración requerida: %s', $key));
        }

        return $value;
    }

    private function assertSchema(string $contents, string $source): void
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $document = new DOMDocument;
            $loaded = $document->loadXML($contents, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $loaded || $document->documentElement?->namespaceURI !== 'http://www.w3.org/2001/XMLSchema') {
            throw new CfdiException(sprintf('El recurso descargado no es un esquema XSD: %s', $source));
        }
    }
}
