<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class InvoiceData
{
    public function __construct(
        public string $version,
        public string $documentType,
        public string $exportCode,
        public string $paymentForm,
        public string $paymentMethod,
        public string $exchangeRate,
        public string $currency,
        public string $issuePostalCode,
        public string $series,
        public string $folio,
    ) {}
}
