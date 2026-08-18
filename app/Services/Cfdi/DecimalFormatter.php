<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class DecimalFormatter
{
    public static function currency(BigDecimal $value): string
    {
        return (string) $value->toScale(2, RoundingMode::HalfUp);
    }

    public static function sixDecimals(BigDecimal $value): string
    {
        return (string) $value->toScale(6, RoundingMode::HalfUp);
    }

    public static function rate(string $value): string
    {
        return self::sixDecimals(BigDecimal::of($value));
    }
}
