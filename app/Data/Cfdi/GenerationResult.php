<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class GenerationResult
{
    public function __construct(
        public string $outputPath,
        public CfdiCalculation $calculation,
        public ValidationResult $validation,
    ) {}
}
