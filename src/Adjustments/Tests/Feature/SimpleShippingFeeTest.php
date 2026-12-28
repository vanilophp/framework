<?php

declare(strict_types=1);

/**
 * Contains the SimpleShippingFeeTest class.
 *
 * @copyright   Copyright (c) 2021 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2021-07-26
 *
 */

namespace Vanilo\Adjustments\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Vanilo\Adjustments\Adjusters\EmbeddedTaxDeduction;
use Vanilo\Adjustments\Adjusters\SimpleShippingFee;
use Vanilo\Adjustments\Adjusters\SimpleTax;
use Vanilo\Adjustments\Models\AdjustmentType;
use Vanilo\Adjustments\Tests\Examples\Order;
use Vanilo\Adjustments\Tests\TestCase;

class SimpleShippingFeeTest extends TestCase
{
    #[Test] public function a_simple_shipping_fee_can_be_added_to_an_adjustable_order()
    {
        $order = Order::create(['items_total' => 15]);
        $order->adjustments()->create(new SimpleShippingFee(5, 49));

        $this->assertCount(1, $order->adjustments());
        $adjustment = $order->adjustments()->first();
        $this->assertInstanceOf(SimpleShippingFee::class, $adjustment->getAdjuster());
        $this->assertEquals(5, $adjustment->getData('amount'));
        $this->assertEquals(49, $adjustment->getData('freeThreshold'));
    }

    #[Test] public function its_value_is_the_configured_amount_if_the_order_items_total_is_lower_than_the_threshold()
    {
        $order = Order::create(['items_total' => 48.99]);
        $order->adjustments()->create(new SimpleShippingFee(5, 49));

        $this->assertEquals(5, $order->adjustments()->total());
    }

    #[Test] public function its_value_is_zero_if_the_order_items_total_is_greater_than_the_threshold()
    {
        $order = Order::create(['items_total' => 50]);
        $order->adjustments()->create(new SimpleShippingFee(5, 49));

        $this->assertEquals(0, $order->adjustments()->total());
    }

    #[Test] public function by_default_the_non_included_taxes_count_towards_the_free_threshold()
    {
        $order = Order::create(['items_total' => 45]);
        $order->adjustments()->create(new SimpleTax(19, false));
        $order->adjustments()->create(new SimpleShippingFee(5, 50));

        $this->assertEquals(0, $order->adjustments()->byType(AdjustmentType::SHIPPING())->total());
        $this->assertFalse($order->adjustments()->byType(AdjustmentType::SHIPPING())->first()->getData('thresholdExcludesTaxes'));
    }

    #[Test] public function the_non_included_taxes_can_be_excluded_from_the_free_threshold()
    {
        $order = Order::create(['items_total' => 45]);
        $order->adjustments()->create(new SimpleTax(19, false));
        $order->adjustments()->create(new SimpleShippingFee(5, 50, true));

        $this->assertEquals(5, $order->adjustments()->byType(AdjustmentType::SHIPPING())->total());
        $this->assertTrue($order->adjustments()->byType(AdjustmentType::SHIPPING())->first()->getData('thresholdExcludesTaxes'));
    }

    #[Test] public function tax_deductions_do_not_get_added_back_when_the_taxes_are_excluded_from_the_free_threshold()
    {
        $order = Order::create(['items_total' => 119]);
        $order->adjustments()->create(new EmbeddedTaxDeduction(19));
        $order->adjustments()->create(new SimpleShippingFee(5, 110, true));

        $this->assertEquals(5, $order->adjustments()->byType(AdjustmentType::SHIPPING())->total());
    }

    #[Test] public function the_tax_exclusion_setting_is_preserved_when_the_adjustment_gets_recalculated()
    {
        $order = Order::create(['items_total' => 45]);
        $order->adjustments()->create(new SimpleTax(19, false));
        $order->adjustments()->create(new SimpleShippingFee(5, 50, true));

        $order->recalculateAdjustments();

        $this->assertEquals(5, $order->adjustments()->byType(AdjustmentType::SHIPPING())->total());
    }

    #[Test] public function existing_adjustments_without_the_tax_exclusion_setting_keep_counting_the_taxes_towards_the_threshold()
    {
        $order = Order::create(['items_total' => 45]);
        $order->adjustments()->create(new SimpleTax(19, false));
        $order->adjustments()->create(new SimpleShippingFee(5, 50));
        $adjustment = $order->adjustments()->byType(AdjustmentType::SHIPPING())->first();
        $adjustment->update(['data' => ['amount' => 5, 'freeThreshold' => 50], 'amount' => 5]);

        $order->recalculateAdjustments();

        $this->assertEquals(0, $order->adjustments()->byType(AdjustmentType::SHIPPING())->total());
    }
}
