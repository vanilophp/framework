<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use Vanilo\Adjustments\Adjusters\EmbeddedTaxDeduction;
use Vanilo\Taxes\Calculators\EmbeddedTaxDeductionCalculator;
use Vanilo\Taxes\TaxCalculators;
use Vanilo\Taxes\Tests\Dummies\SampleAdjustable;
use Vanilo\Taxes\Tests\TestCase;

class EmbeddedTaxDeductionCalculatorTest extends TestCase
{
    #[Test] public function it_can_be_instantiated_via_the_registry()
    {
        $this->assertInstanceOf(EmbeddedTaxDeductionCalculator::class, TaxCalculators::make('embedded_tax_deduction'));
    }

    #[Test] public function it_deducts_the_tax_contained_in_the_gross_price()
    {
        $calculator = TaxCalculators::make('embedded_tax_deduction');

        $this->assertEquals(-19, $calculator->calculate(new SampleAdjustable(119), ['rate' => 19])->getValue());
        $this->assertEquals(-16.67, $calculator->calculate(new SampleAdjustable(100), ['rate' => 20])->getValue());
    }

    #[Test] public function it_returns_a_non_included_embedded_tax_deduction_adjuster_with_the_configured_title()
    {
        $calculator = TaxCalculators::make('embedded_tax_deduction');

        $adjuster = $calculator->getAdjuster(['rate' => 19, 'title' => 'Export']);
        $this->assertInstanceOf(EmbeddedTaxDeduction::class, $adjuster);
        $this->assertFalse($adjuster->isIncluded());
        $this->assertEquals('Export', $adjuster->getTitle());
        $this->assertEquals('Tax deduction 8.1%', $calculator->getAdjuster(['rate' => 8.1])->getTitle());
    }

    #[Test] public function it_deducts_nothing_if_there_is_no_configuration()
    {
        $this->assertEquals(0, TaxCalculators::make('embedded_tax_deduction')->calculate(new SampleAdjustable(119))->getValue());
    }
}
