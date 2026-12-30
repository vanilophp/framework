<?php

declare(strict_types=1);

/**
 * Contains the AvailableShippingMethodsTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Foundation\Tests;

use Konekt\Address\Models\Zone;
use Konekt\Address\Models\ZoneScope;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Checkout\Facades\Checkout;
use Vanilo\Foundation\Models\ShippingMethod;
use Vanilo\Foundation\Shipping\FlatFeeCalculator;
use Vanilo\Foundation\Shipping\Method\Eligibility\AvailableShippingMethods;
use Vanilo\Foundation\Shipping\WeightBasedShippingFeeCalculator;
use Vanilo\Foundation\Tests\Factories\AddressFactory;
use Vanilo\Foundation\Tests\Factories\ProductFactory;
use Vanilo\Foundation\Tests\Factories\ShippingCategoryFactory;
use Vanilo\Shipment\Models\ShippingCategoryMatchingCondition;

class AvailableShippingMethodsTest extends TestCase
{
    #[Test] public function weight_based_methods_are_offered_only_if_they_have_a_price_for_the_weight_of_the_checkout()
    {
        $this->weightBasedMethod('Letter', min: 0, max: 0.5);
        $this->weightBasedMethod('Parcel', min: 0, max: 10);
        $this->weightBasedMethod('Pallet', min: 10, max: null);
        $product = ProductFactory::new()->create(['weight' => 0.5]);

        $this->putInTheCheckout($product);
        $this->assertOffered(['Letter', 'Parcel']);

        $this->putInTheCheckout($product);
        $this->assertOffered(['Parcel']);

        $this->putInTheCheckout($product, 19);
        $this->assertOffered(['Pallet']);
    }

    #[Test] public function the_weight_does_not_affect_methods_with_other_calculators()
    {
        ShippingMethod::create(['name' => 'No calculator']);
        ShippingMethod::create(['name' => 'Flat', 'calculator' => FlatFeeCalculator::ID, 'configuration' => ['cost' => 5]]);
        $this->weightBasedMethod('Letter', min: 0, max: 0.5);

        $this->putInTheCheckout(ProductFactory::new()->create(['weight' => 500]));

        $this->assertOffered(['No calculator', 'Flat']);
    }

    #[Test] public function the_weight_check_can_be_turned_off()
    {
        $this->weightBasedMethod('Letter', min: 0, max: 0.5);
        $this->putInTheCheckout(ProductFactory::new()->create(['weight' => 500]));

        $this->assertOffered([]);
        $this->assertOffered(['Letter'], $this->availableShippingMethods()->withoutWeightCheck());
    }

    #[Test] public function the_zone_check_can_be_turned_off()
    {
        $zone = Zone::create(['name' => 'Benelux', 'scope' => ZoneScope::SHIPPING()]);
        ShippingMethod::create(['name' => 'Benelux only', 'zone_id' => $zone->id]);
        ShippingMethod::create(['name' => 'Worldwide']);
        $this->putInTheCheckout(ProductFactory::new()->create());
        Checkout::setShippingAddress(AddressFactory::new()->make(['country_id' => 'JP']));

        $this->assertOffered(['Worldwide']);
        $this->assertOffered(['Benelux only', 'Worldwide'], $this->availableShippingMethods()->withoutZoneCheck());
    }

    #[Test] public function methods_requiring_at_least_one_product_of_a_category_are_offered_if_one_or_more_products_match()
    {
        $bulky = ShippingCategoryFactory::new()->create();
        ShippingMethod::create([
            'name' => 'Freight',
            'shipping_category_id' => $bulky->id,
            'shipping_category_matching_condition' => ShippingCategoryMatchingCondition::AT_LEAST_ONE,
        ]);

        $this->putInTheCheckout(ProductFactory::new()->create());
        $this->assertOffered([]);

        $this->putInTheCheckout(ProductFactory::new()->create(['shipping_category_id' => $bulky->id]));
        $this->assertOffered(['Freight']);

        $this->putInTheCheckout(ProductFactory::new()->create(['shipping_category_id' => $bulky->id]));
        $this->assertOffered(['Freight']);
    }

    #[Test] public function the_category_check_can_be_turned_off()
    {
        $fragile = ShippingCategoryFactory::new()->create();
        ShippingMethod::create([
            'name' => 'Nothing fragile',
            'shipping_category_id' => $fragile->id,
            'shipping_category_matching_condition' => ShippingCategoryMatchingCondition::NONE,
        ]);
        ShippingMethod::create(['name' => 'Anything']);
        $this->putInTheCheckout(ProductFactory::new()->create(['shipping_category_id' => $fragile->id]));

        $this->assertOffered(['Anything']);
        $this->assertOffered(['Nothing fragile', 'Anything'], $this->availableShippingMethods()->withoutCategoryCheck());
    }

    private function assertOffered(array $expectedNames, ?AvailableShippingMethods $methods = null): void
    {
        $this->assertEqualsCanonicalizing(
            $expectedNames,
            ($methods ?? $this->availableShippingMethods())->get()->pluck('name')->all()
        );
    }

    private function availableShippingMethods(): AvailableShippingMethods
    {
        return AvailableShippingMethods::forCheckout(Checkout::getFacadeRoot());
    }

    private function putInTheCheckout($product, int $quantity = 1): void
    {
        Cart::addItem($product, $quantity);
        Checkout::setCart(Cart::getFacadeRoot());
    }

    private function weightBasedMethod(string $name, float $min, ?float $max): ShippingMethod
    {
        return ShippingMethod::create([
            'name' => $name,
            'calculator' => WeightBasedShippingFeeCalculator::ID,
            'configuration' => ['ranges' => [['min' => $min, 'max' => $max, 'price' => 4.99]]],
        ]);
    }
}
