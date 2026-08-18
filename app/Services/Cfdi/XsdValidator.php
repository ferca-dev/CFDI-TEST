<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use App\Data\Cfdi\ValidationError;
use App\Data\Cfdi\ValidationResult;
use DOMDocument;
use LibXMLError;

final readonly class XsdValidator
{
    public function __construct(private SatSchemaManager $schemas) {}

    public function validateXml(string $xml): ValidationResult
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $document = new DOMDocument;
            $loaded = $document->loadXML($xml, LIBXML_NONET);
            $errors = $this->collectErrors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $loaded) {
            return new ValidationResult(false, $errors);
        }

        return $this->validateDocument($document);
    }

    public function validateDocument(DOMDocument $document): ValidationResult
    {
        $schemaPath = $this->schemas->prepareLocalRootSchema();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $isValid = $document->schemaValidate($schemaPath);
            $errors = $this->collectErrors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $isValid && $errors === []) {
            $errors[] = new ValidationError(
                'error',
                0,
                0,
                0,
                'El documento no superó la validación XSD y libxml no proporcionó un diagnóstico.',
            );
        }

        return new ValidationResult($isValid, $errors);
    }

    /** @return list<ValidationError> */
    private function collectErrors(): array
    {
        return array_map(
            static fn (LibXMLError $error): ValidationError => new ValidationError(
                match ($error->level) {
                    LIBXML_ERR_WARNING => 'advertencia',
                    LIBXML_ERR_FATAL => 'fatal',
                    default => 'error',
                },
                $error->line,
                $error->column,
                $error->code,
                trim($error->message),
            ),
            libxml_get_errors(),
        );
    }
}
