<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class IssuerData
{
    public function __construct(
        public string $taxId,
        public string $name,
        public string $taxRegime,
    ) {}
}
