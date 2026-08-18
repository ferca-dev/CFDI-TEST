<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Cfdi\CfdiCalculator;
use App\Services\Cfdi\CfdiDataFactory;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CfdiCalculatorTest extends TestCase
{
    public function test_it_calculates_amounts_and_taxes_with_exact_decimals(): void
    {
        $data = $this->app->make(CfdiDataFactory::class)->fromJson(
            Storage::disk('local')->get('cfdi/input.json'),
        );

        $calculation = $this->app->make(CfdiCalculator::class)->calculate($data);

        self::assertSame('2296.260000', (string) $calculation->lineItems[0]->amount);
        self::assertSame('367.401600', (string) $calculation->lineItems[0]->vatAmount);
        self::assertSame('890.784000', (string) $calculation->lineItems[1]->vatAmount);
        self::assertSame('26.048000', (string) $calculation->lineItems[2]->vatAmount);
        self::assertSame('8026.46', (string) $calculation->subtotal);
        self::assertSame('1284.23', (string) $calculation->transferredTaxTotal);
        self::assertSame('9310.69', (string) $calculation->total);
        self::assertCount(1, $calculation->taxTransfers);
        self::assertSame('8026.460000', (string) $calculation->taxTransfers[0]->base);
    }
}
