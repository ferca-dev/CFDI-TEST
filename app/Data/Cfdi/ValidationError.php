<?php

declare(strict_types=1);

namespace App\Data\Cfdi;

final readonly class ValidationError
{
    public function __construct(
        public string $severity,
        public int $line,
        public int $column,
        public int $code,
        public string $message,
    ) {}

    public function __toString(): string
    {
        return sprintf(
            '[%s %d] línea %d, columna %d: %s',
            mb_strtoupper($this->severity),
            $this->code,
            $this->line,
            $this->column,
            $this->message,
        );
    }
}
