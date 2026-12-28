<?php

declare(strict_types=1);

/**
 * Contains the DeductiveTaxCalculator class.
 *
 * @copyright   Copyright (c) 2024 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2024-04-03
 *
 */

namespace Vanilo\Taxes\Calculators;

use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Vanilo\Adjustments\Adjusters\SimpleTaxDeduction;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Contracts\DetailedAmount;
use Vanilo\Support\Dto\DetailedAmount as DetailedAmountDto;
use Vanilo\Taxes\Contracts\TaxCalculator;

/** @deprecated as of Vanilo v6.2.0. Use the EmbeddedTaxDeductionCalculator instead. Will be removed in Vanilo 7 */
class DeductiveTaxCalculator implements TaxCalculator
{
    public static function getName(): string
    {
        return __('Deductive [DEPRECATED]');
    }

    public function getAdjuster(?array $configuration = null): SimpleTaxDeduction
    {
        $rate = floatval($configuration['rate'] ?? 0);
        $adjuster = new SimpleTaxDeduction($rate, (bool) ($configuration['included'] ?? false));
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
            'included' => Expect::bool()->nullable(),
        ]);
    }

    public function getSchemaSample(?array $mergeWith = null): array
    {
        return [
            'rate' => 19,
            'title' => 'Tax deduction',
            'included' => false,
        ];
    }
}
