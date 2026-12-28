<?php

declare(strict_types=1);

/**
 * Contains the ShippingThresholdTaxExclusionTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-17
 *
 */

namespace Vanilo\Foundation\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Adjustments\Adjusters\EmbeddedTaxDeduction;
use Vanilo\Adjustments\Adjusters\SimpleDiscount;
use Vanilo\Adjustments\Adjusters\SimpleTax;
use Vanilo\Adjustments\Models\AdjustmentType;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Checkout\Facades\Checkout;
use Vanilo\Foundation\Models\Cart as CartModel;
use Vanilo\Foundation\Shipping\DiscountableShippingFeeCalculator;
use Vanilo\Foundation\Shipping\FlatFeeCalculator;
use Vanilo\Foundation\Shipping\PaymentDependentShippingFeeCalculator;
use Vanilo\Foundation\Tests\Examples\ExampleGrossTaxEngine;
use Vanilo\Foundation\Tests\Examples\ExampleTaxCalculator;
use Vanilo\Foundation\Tests\Examples\ExampleTaxEngine;
use Vanilo\Foundation\Tests\Factories\ProductFactory;
use Vanilo\Shipment\Models\ShippingMethod;
use Vanilo\Taxes\Facades\TaxEngine;
use Vanilo\Taxes\Models\TaxCategory;
use Vanilo\Taxes\Models\TaxCategoryType;
use Vanilo\Taxes\TaxCalculators;

/**
 * The example tax engine adds 19% VAT on top of the (net) item prices,
 * so a cart with a single 48.22 item has a gross total of 57.38
 */
class ShippingThresholdTaxExclusionTest extends TestCase
{
    private TaxCategory $taxCategory;

    protected function setUp(): void
    {
        parent::setUp();

        TaxEngine::extend(ExampleTaxEngine::ID, ExampleTaxEngine::class);
        TaxEngine::extend(ExampleGrossTaxEngine::ID, ExampleGrossTaxEngine::class);
        TaxCalculators::add('example', ExampleTaxCalculator::class);
        config(['vanilo.taxes.engine.driver' => ExampleTaxEngine::ID]);

        $this->taxCategory = TaxCategory::create([
            'name' => 'Physical products',
            'type' => TaxCategoryType::PHYSICAL_GOODS,
        ]);
    }

    #[Test] public function the_feature_is_disabled_by_default()
    {
        $this->assertFalse(config('vanilo.foundation.shipping_thresholds_exclude_taxes'));
    }

    #[Test] public function by_default_the_taxes_added_on_top_of_net_prices_count_towards_the_free_shipping_threshold()
    {
        $this->addNetItemToTheCart(48.22);
        $this->selectShippingMethod(FlatFeeCalculator::ID, ['cost' => 4.99, 'free_threshold' => 50]);

        $this->assertEquals(57.38, round(Cart::itemsTotal(), 2));
        $this->assertEquals(0, $this->shippingAdjustmentAmount());
    }

    #[Test] public function the_free_shipping_threshold_is_compared_to_the_net_items_total_if_the_taxes_are_excluded()
    {
        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);

        $this->addNetItemToTheCart(48.22);
        $this->selectShippingMethod(FlatFeeCalculator::ID, ['cost' => 4.99, 'free_threshold' => 50]);

        $this->assertEquals(4.99, $this->shippingAdjustmentAmount());
        $this->assertEquals(62.37, round(Cart::total(), 2));
    }

    #[Test] public function the_shipping_is_free_if_the_net_items_total_reaches_the_threshold_with_the_taxes_excluded()
    {
        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);

        $this->addNetItemToTheCart(50);
        $this->selectShippingMethod(FlatFeeCalculator::ID, ['cost' => 4.99, 'free_threshold' => 50]);

        $this->assertEquals(0, $this->shippingAdjustmentAmount());
    }

    #[Test] public function the_shipping_adjustment_remembers_whether_the_taxes_are_excluded_from_the_threshold()
    {
        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);

        $this->addNetItemToTheCart(48.22);
        $this->selectShippingMethod(FlatFeeCalculator::ID, ['cost' => 4.99, 'free_threshold' => 50]);

        $adjustment = Cart::adjustments()->byType(AdjustmentType::SHIPPING())->first();
        $this->assertTrue($adjustment->getData('thresholdExcludesTaxes'));
    }

    #[Test] public function the_flat_fee_calculator_compares_the_net_items_total_of_the_checkout_to_the_threshold_if_the_taxes_are_excluded()
    {
        $this->addNetItemToTheCart(48.22);
        $calculator = new FlatFeeCalculator();
        $configuration = ['cost' => 4.99, 'free_threshold' => 50];

        $this->assertEquals(0, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());

        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $this->assertEquals(4.99, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());
        $this->assertEquals(4.99, $calculator->calculate(Cart::getFacadeRoot(), $configuration)->amount()->getValue());
    }

    #[Test] public function the_discounted_threshold_is_compared_to_the_net_items_total_if_the_taxes_are_excluded()
    {
        $this->addNetItemToTheCart(48.22);
        $calculator = new DiscountableShippingFeeCalculator();
        $configuration = ['cost' => 7.99, 'free_threshold' => 100, 'discounted_threshold' => 50, 'discounted_cost' => 3.99];

        $this->assertEquals(3.99, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());

        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $this->assertEquals(7.99, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());

        $this->selectShippingMethod(DiscountableShippingFeeCalculator::ID, $configuration);
        $this->assertEquals(7.99, $this->shippingAdjustmentAmount());
    }

    #[Test] public function the_payment_dependent_fee_compares_the_net_items_total_to_the_threshold_if_the_taxes_are_excluded()
    {
        $this->addNetItemToTheCart(48.22);
        $calculator = new PaymentDependentShippingFeeCalculator();
        $configuration = ['prices' => ['default' => 6], 'free_threshold' => 50];

        $this->assertEquals(0, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());

        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $this->assertEquals(6, $calculator->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());

        $this->selectShippingMethod(PaymentDependentShippingFeeCalculator::ID, $configuration);
        $this->assertEquals(6, $this->shippingAdjustmentAmount());
    }

    #[Test] public function the_threshold_evaluation_of_gross_priced_items_is_the_same_regardless_of_the_setting()
    {
        config(['vanilo.taxes.engine.driver' => ExampleGrossTaxEngine::ID]);
        $configuration = ['cost' => 4.99, 'free_threshold' => 57];

        $this->addNetItemToTheCart(57.38);
        $this->selectShippingMethod(FlatFeeCalculator::ID, $configuration);
        $this->assertEquals(57.38, round(Cart::itemsTotal(), 2));
        $this->assertCount(1, Cart::getItems()->first()->adjustments()->byType(AdjustmentType::TAX()));
        $this->assertEquals(0, $this->shippingAdjustmentAmount());

        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $this->selectShippingMethod(FlatFeeCalculator::ID, $configuration);
        $this->assertEquals(0, $this->shippingAdjustmentAmount());
        $this->assertEquals(0, (new FlatFeeCalculator())->calculate(Checkout::getFacadeRoot(), $configuration)->amount()->getValue());
    }

    /**
     * Each item is a [price, adjusters] pair
     */
    public static function taxScenarios(): array
    {
        $taxOnTop = new SimpleTax(19, false);
        $includedTax = new SimpleTax(19, true);
        $deduction = new EmbeddedTaxDeduction(19);

        return [
            'net price with tax on top' => [[[100, [$taxOnTop]]], [], 100],
            'discounted net price with tax on top' => [[[100, [new SimpleDiscount(20), $taxOnTop]]], [], 80],
            'net price without tax' => [[[100, []]], [], 100],
            'net price with the tax added, then deducted' => [[[100, [$taxOnTop, $deduction]]], [], 100],
            'gross price with included tax' => [[[119, [$includedTax]]], [], 119],
            'gross price with tax deduction' => [[[119, [$deduction]]], [], 100],
            'net and tax deducted gross items together' => [[[100, [$taxOnTop]], [119, [$deduction]]], [], 200],
            'net price with tax on top of the cart' => [[[100, []]], [$taxOnTop], 100],
            'gross price with tax deduction on the cart' => [[[119, []]], [$deduction], 100],
            'net price with tax on the item, deducted on the cart' => [[[100, [$taxOnTop]]], [$deduction], 100],
        ];
    }

    /** The calculators' estimates are based on the items only */
    public static function itemTaxScenarios(): array
    {
        return array_filter(self::taxScenarios(), fn (array $scenario) => [] === $scenario[1]);
    }

    #[Test] #[DataProvider('taxScenarios')] public function the_adjusters_compare_the_total_without_taxes_to_the_threshold(array $items, array $cartAdjusters, float $expected)
    {
        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $cart = $this->createCart($items, $cartAdjusters);

        foreach ([FlatFeeCalculator::class, DiscountableShippingFeeCalculator::class] as $calculator) {
            $reached = (new $calculator())->getAdjuster(['cost' => 5, 'free_threshold' => $expected]);
            $missed = (new $calculator())->getAdjuster(['cost' => 5, 'free_threshold' => $expected + 0.01]);

            $this->assertEquals(0, $reached->createAdjustment($cart)->getAmount(), $calculator);
            $this->assertEquals(5, $missed->createAdjustment($cart)->getAmount(), $calculator);
        }
    }

    #[Test] #[DataProvider('itemTaxScenarios')] public function the_calculators_compare_the_items_total_without_taxes_to_the_threshold(array $items, array $cartAdjusters, float $expected)
    {
        config(['vanilo.foundation.shipping_thresholds_exclude_taxes' => true]);
        $cart = $this->createCart($items);

        foreach ([
            FlatFeeCalculator::class => ['cost' => 5],
            DiscountableShippingFeeCalculator::class => ['cost' => 5],
            PaymentDependentShippingFeeCalculator::class => ['prices' => ['default' => 5]],
        ] as $class => $configuration) {
            $calculator = new $class();

            $this->assertEquals(0, $calculator->calculate($cart, $configuration + ['free_threshold' => $expected])->amount()->getValue(), $class);
            $this->assertEquals(5, $calculator->calculate($cart, $configuration + ['free_threshold' => $expected + 0.01])->amount()->getValue(), $class);
        }
    }

    private function createCart(array $items, array $cartAdjusters = []): CartModel
    {
        $cart = CartModel::create([]);
        foreach ($items as [$price, $adjusters]) {
            $item = $cart->addItem(ProductFactory::new()->create(['price' => $price]));
            foreach ($adjusters as $adjuster) {
                $item->fresh()->adjustments()->create($adjuster);
            }
        }

        foreach ($cartAdjusters as $adjuster) {
            $cart->fresh()->adjustments()->create($adjuster);
        }

        return $cart->fresh();
    }

    private function addNetItemToTheCart(float $price): void
    {
        $product = ProductFactory::new()->create(['price' => $price, 'tax_category_id' => $this->taxCategory->id]);

        Cart::addItem($product);
        Checkout::setCart(Cart::getFacadeRoot());
    }

    private function selectShippingMethod(string $calculator, array $configuration): void
    {
        $shippingMethod = ShippingMethod::create([
            'name' => 'Courier',
            'calculator' => $calculator,
            'configuration' => $configuration,
        ]);

        Checkout::setShippingMethodId($shippingMethod->id);
    }

    private function shippingAdjustmentAmount(): float
    {
        $adjustments = Cart::adjustments()->byType(AdjustmentType::SHIPPING());
        $this->assertCount(1, $adjustments);

        return $adjustments->first()->getAmount();
    }
}
