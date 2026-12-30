<?php

declare(strict_types=1);

/**
 * Contains the WeightBasedShippingFeeCalculatorTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Foundation\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use stdClass;
use Vanilo\Contracts\Shippable;
use Vanilo\Foundation\Models\Product;
use Vanilo\Foundation\Shipping\WeightBasedShippingFeeCalculator;
use Vanilo\Shipment\Exceptions\InvalidShippingConfigurationException;
use Vanilo\Shipment\Models\ShippingFee;
use Vanilo\Shipment\ShippingFeeCalculators;

class WeightBasedShippingFeeCalculatorTest extends TestCaseWithoutDB
{
    private const RANGES = [
        ['min' => 0, 'max' => 1, 'price' => 4.99],
        ['min' => 1, 'max' => 2, 'price' => 6.99],
        ['min' => 2, 'max' => 5, 'price' => 9.99],
    ];

    #[Test] public function it_is_registered_as_a_built_in_calculator()
    {
        $this->assertInstanceOf(WeightBasedShippingFeeCalculator::class, ShippingFeeCalculators::make('weight_based_fee'));
    }

    #[Test] #[DataProvider('weightsWithinTheRanges')] public function the_fee_is_the_price_of_the_range_the_weight_belongs_to(float $weight, float $expectedPrice)
    {
        $this->assertFinalFee($expectedPrice, $this->calculate($weight, self::RANGES));
        $this->assertFinalFee($expectedPrice, $this->calculate($weight, array_reverse(self::RANGES)));
    }

    public static function weightsWithinTheRanges(): array
    {
        return [
            'zero weight' => [0, 4.99],
            'within the first range' => [0.5, 4.99],
            'exactly the upper limit of the first range' => [1, 4.99],
            'just above the upper limit of the first range' => [1.0001, 6.99],
            'exactly the upper limit of the second range' => [2, 6.99],
            'within the last range' => [3, 9.99],
            'exactly the upper limit of the last range' => [5, 9.99],
        ];
    }

    #[Test] public function weights_in_the_gap_between_two_ranges_belong_to_the_heavier_one()
    {
        $ranges = [
            ['min' => 0, 'max' => 1, 'price' => 4.99],
            ['min' => 1.01, 'max' => 2, 'price' => 6.99],
        ];

        $this->assertFinalFee(4.99, $this->calculate(1, $ranges));
        $this->assertFinalFee(6.99, $this->calculate(1.005, $ranges));
        $this->assertFinalFee(6.99, $this->calculate(1.01, $ranges));
    }

    #[Test] public function weights_outside_of_the_ranges_get_the_price_of_the_closest_range_as_an_estimate()
    {
        $ranges = [
            ['min' => 1, 'max' => 2, 'price' => 6.99],
            ['min' => 2, 'max' => 5, 'price' => 9.99],
        ];

        $this->assertEstimatedFee(6.99, $this->calculate(0.9999, $ranges));
        $this->assertFinalFee(6.99, $this->calculate(1, $ranges));
        $this->assertEstimatedFee(9.99, $this->calculate(5.0001, $ranges));
        $this->assertEstimatedFee(9.99, $this->calculate(500, $ranges));
    }

    #[Test] public function the_last_range_can_be_unlimited()
    {
        $this->assertFinalFee(19.99, $this->calculate(500, [...self::RANGES, ['min' => 5, 'max' => null, 'price' => 19.99]]));
        $this->assertFinalFee(19.99, $this->calculate(500, [...self::RANGES, ['min' => 5, 'price' => 19.99]]));
    }

    #[Test] public function the_fee_is_an_estimate_if_the_weight_is_unknown()
    {
        $calculator = new WeightBasedShippingFeeCalculator();

        $this->assertEstimatedFee(4.99, $calculator->calculate(null, ['ranges' => self::RANGES]));
        $this->assertEstimatedFee(4.99, $calculator->calculate(new stdClass(), ['ranges' => self::RANGES]));
    }

    #[Test] public function the_fee_of_a_product_alone_is_an_estimate()
    {
        $fee = (new WeightBasedShippingFeeCalculator())->calculate(new Product(['weight' => 1.5]), ['ranges' => self::RANGES]);

        $this->assertEstimatedFee(6.99, $fee);
    }

    #[Test] public function it_can_ship_the_weights_covered_by_the_ranges()
    {
        $this->assertFalse($this->canShip(0.9999, [['min' => 1, 'max' => 2, 'price' => 6.99]]));
        $this->assertTrue($this->canShip(1, [['min' => 1, 'max' => 2, 'price' => 6.99]]));
        $this->assertTrue($this->canShip(2, [['min' => 1, 'max' => 2, 'price' => 6.99]]));
        $this->assertFalse($this->canShip(2.0001, [['min' => 1, 'max' => 2, 'price' => 6.99]]));
        $this->assertTrue($this->canShip(500, [['min' => 1, 'max' => null, 'price' => 6.99]]));
    }

    #[Test] public function the_configuration_can_contain_numeric_strings()
    {
        $ranges = [['min' => '0', 'max' => '1.5', 'price' => '4.99'], ['min' => '1.5', 'max' => '10', 'price' => '6.99']];

        $this->assertFinalFee(4.99, $this->calculate(1.5, $ranges));
        $this->assertFinalFee(6.99, $this->calculate(9, $ranges));
    }

    #[Test] public function the_keys_of_the_ranges_do_not_matter()
    {
        // The admin panel shows lists as {"0": {...}, "1": {...}}, so deleting a range leaves a gap in the keys
        $ranges = json_decode('{"0": {"min": 0, "max": 1, "price": 4.99}, "2": {"min": 1, "max": 5, "price": 9.99}}', true);

        $this->assertFinalFee(4.99, $this->calculate(1, $ranges));
        $this->assertFinalFee(9.99, $this->calculate(5, $ranges));
    }

    #[Test] public function the_adjuster_gets_the_title_from_the_configuration()
    {
        $calculator = new WeightBasedShippingFeeCalculator();

        $this->assertEquals('DHL', $calculator->getAdjuster(['title' => 'DHL', 'ranges' => self::RANGES])->getTitle());
        $this->assertEquals('Shipping fee', $calculator->getAdjuster(['title' => null, 'ranges' => self::RANGES])->getTitle());
        $this->assertEquals('Shipping fee', $calculator->getAdjuster(['ranges' => self::RANGES])->getTitle());
    }

    #[Test] public function the_sample_configuration_is_valid()
    {
        $calculator = new WeightBasedShippingFeeCalculator();
        $sample = $calculator->getSchemaSample();

        $this->assertFinalFee(6.99, $this->calculate(1.5, $sample['ranges']));
        $this->assertNotNull($calculator->getAdjuster($sample));
    }

    #[Test] #[DataProvider('invalidConfigurations')] public function an_exception_is_thrown_if_the_configuration_is_invalid(?array $configuration, string $expectedMessage)
    {
        $calculator = new WeightBasedShippingFeeCalculator();

        foreach ([
            fn () => $calculator->calculate(null, $configuration),
            fn () => $calculator->canShip(new stdClass(), $configuration),
            fn () => $calculator->getAdjuster($configuration),
        ] as $action) {
            try {
                $action();
                $this->fail('The invalid configuration was accepted');
            } catch (InvalidShippingConfigurationException $e) {
                $this->assertStringContainsString($expectedMessage, $e->getMessage());
            }
        }
    }

    public static function invalidConfigurations(): array
    {
        return [
            'no configuration' => [null, "'ranges' is missing"],
            'no ranges' => [['title' => 'DHL'], "'ranges' is missing"],
            'empty ranges' => [['ranges' => []], "'ranges'"],
            'no min' => [['ranges' => [['max' => 1, 'price' => 5]]], 'min\' is missing'],
            'no price' => [['ranges' => [['min' => 0, 'max' => 1]]], 'price\' is missing'],
            'typo in max' => [['ranges' => [['min' => 0, 'maximum' => 1, 'price' => 5]]], 'maximum'],
            'decimal comma' => [['ranges' => [['min' => 0, 'max' => 1, 'price' => '4,99']]], 'price'],
            'negative min' => [['ranges' => [['min' => -1, 'max' => 1, 'price' => 5]]], 'must not be negative'],
            'max is lower than min' => [['ranges' => [['min' => 2, 'max' => 1, 'price' => 5]]], 'must be higher'],
            'max equals to min' => [['ranges' => [['min' => 1, 'max' => 1, 'price' => 5]]], 'must be higher'],
            'overlapping ranges' => [
                ['ranges' => [['min' => 0, 'max' => 2, 'price' => 5], ['min' => 1, 'max' => 3, 'price' => 7]]], 'must not overlap'
            ],
            'range after an unlimited one' => [
                ['ranges' => [['min' => 0, 'max' => null, 'price' => 5], ['min' => 1, 'max' => 3, 'price' => 7]]], 'must not overlap'
            ],
        ];
    }

    private function calculate(float $weight, array $ranges): ShippingFee
    {
        return (new WeightBasedShippingFeeCalculator())->calculate($this->parcel($weight), ['ranges' => $ranges]);
    }

    private function canShip(float $weight, array $ranges): bool
    {
        return (new WeightBasedShippingFeeCalculator())->canShip($this->parcel($weight), ['ranges' => $ranges]);
    }

    private function parcel(float $weight): Shippable
    {
        return $this->createConfiguredStub(Shippable::class, ['weight' => $weight]);
    }

    private function assertFinalFee(float $expected, ShippingFee $fee): void
    {
        $this->assertSame($expected, $fee->amount()->getValue());
        $this->assertFalse($fee->isEstimate());
    }

    private function assertEstimatedFee(float $expected, ShippingFee $fee): void
    {
        $this->assertSame($expected, $fee->amount()->getValue());
        $this->assertTrue($fee->isEstimate());
    }
}
