<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class ReceiverData
{
    public function __construct(
        public string $taxId,
        public string $name,
        public string $taxRegime,
        public string $fiscalPostalCode,
        public string $cfdiUse,
    ) {}
}
