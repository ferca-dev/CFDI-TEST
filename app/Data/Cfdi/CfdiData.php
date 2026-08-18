<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class CfdiData
{
    /** @param non-empty-list<LineItemData> $items */
    public function __construct(
        public InvoiceData $invoice,
        public IssuerData $issuer,
        public ReceiverData $receiver,
        public array $items,
    ) {}
}
