<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

use Brick\Math\BigDecimal;

final readonly class TaxTransfer
{
    public function __construct(
        public string $taxCode,
        public string $factorType,
        public BigDecimal $rate,
        public BigDecimal $base,
        public BigDecimal $amount,
    ) {}
}
