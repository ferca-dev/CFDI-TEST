<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

use Brick\Math\BigDecimal;

final readonly class CfdiCalculation
{
    /**
     * @param  non-empty-list<LineItemCalculation>  $lineItems
     * @param  non-empty-list<TaxTransfer>  $taxTransfers
     */
    public function __construct(
        public array $lineItems,
        public array $taxTransfers,
        public BigDecimal $subtotal,
        public BigDecimal $transferredTaxTotal,
        public BigDecimal $total,
    ) {}
}
