<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class LineItemData
{
    public function __construct(
        public string $quantity,
        public string $unitCode,
        public string $unitName,
        public string $unitPrice,
        public string $productServiceCode,
        public string $description,
        public string $taxObjectCode,
        public string $vatRate,
    ) {}
}
