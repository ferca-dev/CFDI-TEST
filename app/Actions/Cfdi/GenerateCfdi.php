<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Data\Cfdi\CfdiGenerationContext;
use App\Data\Cfdi\GenerationResult;
use App\Exceptions\CfdiException;
use App\Services\Cfdi\CfdiCalculator;
use App\Services\Cfdi\CfdiDataFactory;
use App\Services\Cfdi\CfdiXmlGenerator;
use App\Services\Cfdi\SatSchemaManager;
use App\Services\Cfdi\XsdValidator;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;

final readonly class GenerateCfdi
{
    public function __construct(
        private CfdiDataFactory $dataFactory,
        private CfdiCalculator $calculator,
        private CfdiXmlGenerator $xmlGenerator,
        private SatSchemaManager $schemas,
        private XsdValidator $validator,
        private FilesystemFactory $filesystems,
        private ConfigRepository $config,
    ) {}

    public function execute(string $inputPath, string $outputPath, ?string $date = null): GenerationResult
    {
        $disk = $this->disk();
        if (! $disk->exists($inputPath)) {
            throw new CfdiException(sprintf('No existe el archivo JSON de entrada: %s', $inputPath));
        }

        $data = $this->dataFactory->fromJson($disk->get($inputPath));
        $calculation = $this->calculator->calculate($data);
        $context = CfdiGenerationContext::forTechnicalTest(
            $this->issueDate($date),
            $this->requiredConfigString('cfdi.test_certificate.number'),
            $this->requiredConfigString('cfdi.test_certificate.seal_text'),
            $this->requiredConfigString('cfdi.test_certificate.certificate_text'),
        );
        $document = $this->xmlGenerator->generate($data, $calculation, $context);
        $xml = $document->saveXML();
        if ($xml === false || ! $disk->put($outputPath, $xml)) {
            throw new CfdiException(sprintf('No se pudo guardar el XML generado: %s', $outputPath));
        }

        $this->schemas->install();
        $validation = $this->validator->validateDocument($document);

        return new GenerationResult($outputPath, $calculation, $validation);
    }

    private function issueDate(?string $value): DateTimeImmutable
    {
        $timezone = new DateTimeZone($this->requiredConfigString('cfdi.timezone'));
        if ($value === null || $value === '') {
            return new DateTimeImmutable('now', $timezone);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $value, $timezone);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new CfdiException('La fecha de emisión no es válida. Se esperaba AAAA-MM-DDThh:mm:ss.');
        }

        return $date;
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
}
