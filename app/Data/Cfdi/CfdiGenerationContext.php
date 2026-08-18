<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

use DateTimeImmutable;

final readonly class CfdiGenerationContext
{
    public function __construct(
        public DateTimeImmutable $issueDate,
        public string $seal,
        public string $certificateNumber,
        public string $certificate,
    ) {}

    public static function forTechnicalTest(
        DateTimeImmutable $issueDate,
        string $certificateNumber,
        string $sealText,
        string $certificateText,
    ): self {
        return new self(
            $issueDate,
            base64_encode($sealText),
            $certificateNumber,
            base64_encode($certificateText),
        );
    }
}
