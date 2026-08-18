<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

use Brick\Math\BigDecimal;

final readonly class LineItemCalculation
{
    public function __construct(
        public BigDecimal $amount,
        public BigDecimal $taxBase,
        public BigDecimal $vatAmount,
    ) {}
}
