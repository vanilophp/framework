<?php

declare(strict_types=1);

/**
 * Contains the WeightBasedShippingFeeTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Foundation\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Adjustments\Models\AdjustmentType;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Checkout\Facades\Checkout;
use Vanilo\Contracts\Buyable;
use Vanilo\Foundation\Factories\OrderFactory;
use Vanilo\Foundation\Models\Order;
use Vanilo\Foundation\Models\Product;
use Vanilo\Foundation\Models\ShippingMethod;
use Vanilo\Foundation\Shipping\WeightBasedShippingFee;
use Vanilo\Foundation\Shipping\WeightBasedShippingFeeCalculator;
use Vanilo\Foundation\Tests\Factories\MasterProductFactory;
use Vanilo\Foundation\Tests\Factories\MasterProductVariantFactory;
use Vanilo\Foundation\Tests\Factories\ProductFactory;
use Vanilo\Foundation\Tests\Factories\ShippingCategoryFactory;
use Vanilo\Order\Generators\NanoIdGenerator;

class WeightBasedShippingFeeTest extends TestCase
{
    #[Test] public function the_cart_gets_the_shipping_fee_that_belongs_to_the_weight_of_its_items()
    {
        Cart::addItem($this->product(0.75, price: 20), 2);
        $this->selectShippingMethod($this->shippingMethod());

        $adjustments = Cart::adjustments()->byType(AdjustmentType::SHIPPING());
        $this->assertCount(1, $adjustments);
        $adjustment = $adjustments->first();
        $this->assertEquals(6.99, $adjustment->getAmount());
        $this->assertEquals('DHL parcel', $adjustment->getTitle());
        $this->assertTrue($adjustment->isCharge());
        $this->assertFalse($adjustment->isIncluded());

        $this->assertEquals(40, Cart::itemsTotal());
        $this->assertEquals(46.99, Cart::total());
        $this->assertEquals(6.99, Checkout::getShippingAmount()->getValue());
    }

    #[Test] public function the_shipping_fee_follows_the_weight_of_the_cart()
    {
        $dumbbell = $this->product(1.5);
        Cart::addItem($this->product(0.4));
        $this->selectShippingMethod($this->shippingMethod());
        $this->assertShippingFee(4.99);

        $item = Cart::addItem($dumbbell);
        $this->assertShippingFee(6.99);

        Cart::addItem($dumbbell);
        $this->assertShippingFee(9.99);

        Cart::removeItem($item);
        $this->assertShippingFee(4.99);
    }

    #[Test] public function a_cart_that_is_too_heavy_for_the_ranges_gets_the_highest_fee_instead_of_free_shipping()
    {
        Cart::addItem($this->product(20));
        $this->selectShippingMethod($this->shippingMethod());

        $this->assertShippingFee(9.99);
    }

    #[Test] public function products_in_a_not_shippable_category_do_not_affect_the_fee()
    {
        $notShippable = ShippingCategoryFactory::new()->notShippable()->create();
        $shippable = ShippingCategoryFactory::new()->create();

        Cart::addItem($this->product(0.4, shippingCategoryId: $shippable->id));
        Cart::addItem($this->product(20, shippingCategoryId: $notShippable->id));
        $this->selectShippingMethod($this->shippingMethod());
        $this->assertShippingFee(4.99);

        Cart::addItem($this->product(1.5, shippingCategoryId: null));
        $this->assertShippingFee(6.99);
    }

    #[Test] public function variants_without_their_own_weight_have_the_weight_of_their_master_product()
    {
        $master = MasterProductFactory::new()->create(['weight' => 1.5]);
        Cart::addItem(MasterProductVariantFactory::new()->create(['master_product_id' => $master->id]));
        $this->selectShippingMethod($this->shippingMethod());
        $this->assertShippingFee(6.99);

        Cart::addItem(MasterProductVariantFactory::new()->create(['master_product_id' => $master->id, 'weight' => 3]));
        $this->assertShippingFee(9.99);
    }

    #[Test] public function cart_items_can_have_their_own_weight_as_a_custom_attribute()
    {
        Schema::table('cart_items', fn (Blueprint $table) => $table->decimal('weight', 15, 4)->nullable());

        // The weight isn't passed to addItem() because Eloquent remembers the columns of the table from earlier tests
        Cart::addItem($this->product(0.1), 2)->forceFill(['weight' => 0.5])->save();
        Cart::addItem($this->product(0.4));
        $this->selectShippingMethod($this->shippingMethod());

        $this->assertEquals(1.4, Checkout::weight());
        $this->assertShippingFee(6.99);
    }

    #[Test] public function the_fee_can_be_calculated_for_carts_checkouts_and_orders()
    {
        $product = $this->product(0.75);
        $shippingMethod = $this->shippingMethod();
        Cart::addItem($product, 2);
        Checkout::setCart(Cart::getFacadeRoot());

        foreach ([Cart::getFacadeRoot(), Cart::model(), Checkout::getFacadeRoot(), $this->order($product, 2)] as $subject) {
            $fee = $shippingMethod->estimate($subject);
            $this->assertEquals(6.99, $fee->amount()->getValue(), $subject::class);
            $this->assertFalse($fee->isEstimate(), $subject::class);
        }
    }

    #[Test] public function the_shipping_fee_of_an_order_can_be_recalculated()
    {
        $order = $this->order($this->product(0.75), 2);
        $order->adjustments()->create($this->shippingMethod()->getCalculator()->getAdjuster($this->configuration()));
        $this->assertDatabaseHas('adjustments', ['adjuster' => WeightBasedShippingFee::ALIAS, 'amount' => 6.99]);

        $order = $order->fresh();
        $order->recalculateAdjustments();
        $this->assertEquals(6.99, $order->fresh()->adjustments()->first()->getAmount());

        $order->items->first()->update(['quantity' => 4]);
        $order = $order->fresh();
        $order->recalculateAdjustments();
        $this->assertEquals(9.99, $order->fresh()->adjustments()->first()->getAmount());
    }

    #[Test] public function the_fee_is_the_price_of_the_shipping_line_if_shipping_lines_are_enabled()
    {
        config(['vanilo.foundation.use_shipping_lines' => true]);
        $shippingMethod = $this->shippingMethod();

        Cart::addItem($this->product(0.75, price: 20), 2);
        $this->selectShippingMethod($shippingMethod);
        $this->assertEquals(6.99, $this->shippingLinePrice($shippingMethod));
        $this->assertEquals(46.99, Cart::total());
        $this->assertEquals(6.99, Checkout::getShippingAmount()->getValue());
        $this->assertCount(0, Cart::adjustments()->byType(AdjustmentType::SHIPPING()));
    }

    private function assertShippingFee(float $expected): void
    {
        $adjustments = Cart::adjustments()->byType(AdjustmentType::SHIPPING());

        $this->assertCount(1, $adjustments);
        $this->assertEquals($expected, $adjustments->first()->getAmount());
        $this->assertEquals($expected, Checkout::getShippingAmount()->getValue());
    }

    private function shippingLinePrice(Buyable $shippingMethod): float
    {
        $lines = Cart::getItems()->filter(fn ($item) => $item->product_type === $shippingMethod->morphTypeName());
        $this->assertCount(1, $lines);

        return floatval($lines->first()->price);
    }

    private function selectShippingMethod(ShippingMethod $shippingMethod): void
    {
        Checkout::setCart(Cart::getFacadeRoot());
        Checkout::setShippingMethodId($shippingMethod->id);
    }

    private function shippingMethod(): ShippingMethod
    {
        return ShippingMethod::create([
            'name' => 'DHL',
            'calculator' => WeightBasedShippingFeeCalculator::ID,
            'configuration' => $this->configuration(),
        ]);
    }

    private function configuration(): array
    {
        return [
            'title' => 'DHL parcel',
            'ranges' => [
                ['min' => 0, 'max' => 1, 'price' => 4.99],
                ['min' => 1, 'max' => 2, 'price' => 6.99],
                ['min' => 2, 'max' => 5, 'price' => 9.99],
            ],
        ];
    }

    private function product(float $weight, float $price = 10, ?int $shippingCategoryId = null): Product
    {
        return ProductFactory::new()->create([
            'weight' => $weight,
            'price' => $price,
            'shipping_category_id' => $shippingCategoryId,
        ]);
    }

    private function order(Product $product, int $quantity): Order
    {
        return (new OrderFactory(new NanoIdGenerator()))
            ->createFromDataArray([], [['product' => $product, 'quantity' => $quantity]])
            ->fresh();
    }
}
