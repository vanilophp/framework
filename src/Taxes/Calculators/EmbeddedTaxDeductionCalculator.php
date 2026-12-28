<?php

declare(strict_types=1);

/**
 * Contains the EmbeddedTaxDeductionCalculator class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-28
 *
 */

namespace Vanilo\Taxes\Calculators;

use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Vanilo\Adjustments\Adjusters\EmbeddedTaxDeduction;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Contracts\DetailedAmount;
use Vanilo\Support\Dto\DetailedAmount as DetailedAmountDto;
use Vanilo\Taxes\Contracts\TaxCalculator;

/**
 * Deducts the tax from the gross prices that already contain it, e.g. for tax-free export sales.
 * The configured rate is the one that the prices include, not the rate of the destination.
 */
class EmbeddedTaxDeductionCalculator implements TaxCalculator
{
    public static function getName(): string
    {
        return __('Embedded tax deduction (from gross prices)');
    }

    public function getAdjuster(?array $configuration = null): EmbeddedTaxDeduction
    {
        $rate = floatval($configuration['rate'] ?? 0);
        $adjuster = new EmbeddedTaxDeduction($rate);
        $adjuster->setTitle($configuration['title'] ?? "Tax deduction $rate%");

        return $adjuster;
    }

    public function calculate(Adjustable $subject, ?array $configuration = null): DetailedAmount
    {
        $adjuster = $this->getAdjuster($configuration);

        return DetailedAmountDto::fromArray([[
            'title' => $adjuster->getTitle(),
            'amount' => $adjuster->createAdjustment($subject)->getAmount(),
        ]]);
    }

    public function getSchema(): Schema
    {
        return Expect::structure([
            'rate' => Expect::float()->required(),
            'title' => Expect::string()->nullable(),
        ]);
    }

    public function getSchemaSample(?array $mergeWith = null): array
    {
        return [
            'rate' => 19,
            'title' => 'Tax deduction',
        ];
    }
}
