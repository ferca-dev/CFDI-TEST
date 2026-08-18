<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class ValidationResult
{
    /** @param list<ValidationError> $errors */
    public function __construct(
        public bool $isValid,
        public array $errors,
    ) {}
}
