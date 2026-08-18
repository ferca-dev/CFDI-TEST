<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use App\Data\Cfdi\CfdiCalculation;
use App\Data\Cfdi\CfdiData;
use App\Data\Cfdi\LineItemCalculation;
use App\Data\Cfdi\TaxTransfer;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class CfdiCalculator
{
    private const string VAT_TAX_CODE = '002';

    private const string FACTOR_TYPE = 'Tasa';

    private const int INTERNAL_SCALE = 6;

    public function calculate(CfdiData $data): CfdiCalculation
    {
        $lineItemCalculations = [];
        $subtotalExact = BigDecimal::zero();

        /** @var array<string, array{rate: BigDecimal, base: BigDecimal, tax: BigDecimal}> $groups */
        $groups = [];

        foreach ($data->items as $item) {
            $amount = BigDecimal::of($item->quantity)
                ->multipliedBy(BigDecimal::of($item->unitPrice))
                ->toScale(self::INTERNAL_SCALE, RoundingMode::HalfUp);
            $rate = BigDecimal::of($item->vatRate)->toScale(self::INTERNAL_SCALE);
            $vatAmount = $amount
                ->multipliedBy($rate)
                ->toScale(self::INTERNAL_SCALE, RoundingMode::HalfUp);

            $lineItemCalculations[] = new LineItemCalculation($amount, $amount, $vatAmount);
            $subtotalExact = $subtotalExact->plus($amount);

            $groupKey = implode('|', [self::VAT_TAX_CODE, self::FACTOR_TYPE, (string) $rate]);
            $group = $groups[$groupKey] ?? [
                'rate' => $rate,
                'base' => BigDecimal::zero(),
                'tax' => BigDecimal::zero(),
            ];
            $group['base'] = $group['base']->plus($amount);
            $group['tax'] = $group['tax']->plus($vatAmount);
            $groups[$groupKey] = $group;
        }

        $taxTransfers = [];
        $transferredTaxTotal = BigDecimal::zero();
        foreach ($groups as $group) {
            $groupAmount = $group['tax']->toScale(2, RoundingMode::HalfUp);
            $taxTransfers[] = new TaxTransfer(
                self::VAT_TAX_CODE,
                self::FACTOR_TYPE,
                $group['rate'],
                $group['base'],
                $groupAmount,
            );
            $transferredTaxTotal = $transferredTaxTotal->plus($groupAmount);
        }

        $subtotal = $subtotalExact->toScale(2, RoundingMode::HalfUp);
        $transferredTaxTotal = $transferredTaxTotal->toScale(2, RoundingMode::HalfUp);

        /** @var non-empty-list<LineItemCalculation> $lineItemCalculations */
        /** @var non-empty-list<TaxTransfer> $taxTransfers */
        return new CfdiCalculation(
            $lineItemCalculations,
            $taxTransfers,
            $subtotal,
            $transferredTaxTotal,
            $subtotal->plus($transferredTaxTotal)->toScale(2, RoundingMode::HalfUp),
        );
    }
}
