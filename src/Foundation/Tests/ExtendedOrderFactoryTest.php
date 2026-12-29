<?php

declare(strict_types=1);

/**
 * Contains the ExtendedOrderFactoryTest class.
 *
 * @copyright   Copyright (c) 2023 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2023-03-05
 *
 */

namespace Vanilo\Foundation\Tests;

use Konekt\Address\Models\Country;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Adjustments\Models\AdjustmentType;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Checkout\Facades\Checkout;
use Vanilo\Foundation\Factories\OrderFactory;
use Vanilo\Foundation\Models\Cart as CartModel;
use Vanilo\Foundation\Models\Channel;
use Vanilo\Foundation\Models\Order;
use Vanilo\Foundation\Shipping\FlatFeeCalculator;
use Vanilo\Foundation\Tests\Factories\AddressFactory;
use Vanilo\Foundation\Tests\Factories\BillpayerFactory;
use Vanilo\Foundation\Tests\Factories\ProductFactory;
use Vanilo\Order\Generators\NanoIdGenerator;
use Vanilo\Shipment\Models\ShippingMethod;

class ExtendedOrderFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Country::firstOrCreate(
            ['id' => 'RU'],
            ['name' => 'Russia', 'phonecode' => 7, 'is_eu_member' => false],
        );
    }

    #[Test] public function it_copies_the_shipping_adjustment_over_from_the_cart_to_the_order()
    {
        $product = ProductFactory::new()->create(['price' => 25]);
        $shippingMethod = ShippingMethod::create([
            'name' => 'Delivery to your Door',
            'calculator' => FlatFeeCalculator::ID,
            'configuration' => ['cost' => 5],
        ]);

        Cart::addItem($product);
        Checkout::setCart(Cart::getFacadeRoot());
        $this->completeCheckout($shippingMethod->id);

        $this->assertCount(1, Cart::adjustments()->byType(AdjustmentType::SHIPPING()));
        $this->assertEquals(30, Checkout::total());

        $factory = new OrderFactory(new NanoIdGenerator());
        $order = $factory->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertInstanceOf(Order::class, $order);
        $adjustments = $order->adjustments();
        $this->assertCount(1, $adjustments);
        $this->assertEquals(AdjustmentType::SHIPPING(), $adjustments->first()->getType());
        $this->assertEquals(30, $order->total());
        $this->assertEquals(25, $order->itemsTotal());
    }

    #[Test] public function it_maps_the_parent_relationships_correctly()
    {
        $product1 = ProductFactory::new()->create(['price' => 25]);
        $product2 = ProductFactory::new()->create(['price' => 50]);
        $product3 = ProductFactory::new()->create(['price' => 90]);

        $shippingMethod = ShippingMethod::create([
            'name' => 'Delivery to your Door',
            'calculator' => FlatFeeCalculator::ID,
            'configuration' => ['cost' => 5],
        ]);

        $irrelevantItem1 = Cart::addItem($product3);
        $irrelevantItem1->delete(); // Test hardening, so that 1,2,3 IDs are not matched between cart item/order item
        $mainItem = Cart::addItem($product1);
        Cart::addSubItem($mainItem, $product2);
        Cart::addItem($product3);

        Checkout::setCart(Cart::getFacadeRoot());
        $this->completeCheckout($shippingMethod->id);

        $factory = new OrderFactory(new NanoIdGenerator());
        $order = $factory->createFromCheckout(Checkout::getFacadeRoot());

        $item1 = $order->getItems()->where('product_id', $product1->id)->first();
        $item2 = $order->getItems()->where('product_id', $product2->id)->first();
        $item3 = $order->getItems()->where('product_id', $product3->id)->first();
        $this->assertEquals($item1->id, $item2->parent_id);
        $this->assertNull($item3->parent_id);
    }

    #[Test] public function the_order_gets_the_channel_of_the_cart()
    {
        $channel = Channel::create(['name' => 'Web']);
        app(ChannelContext::class)->set($channel);
        Cart::addItem(ProductFactory::new()->create());
        Checkout::setCart(Cart::getFacadeRoot());
        $this->completeCheckout($this->shippingMethod()->id);

        // The cart's channel is what matters, not the one that is current when creating the order
        app(ChannelContext::class)->forget();
        $order = (new OrderFactory(new NanoIdGenerator()))->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertEquals($channel->id, $order->fresh()->channel_id);
    }

    #[Test] public function the_order_gets_the_channel_of_the_cart_if_the_checkout_contains_the_cart_model()
    {
        $channel = Channel::create(['name' => 'Web']);
        $cart = CartModel::create(['channel_id' => $channel->id]);
        $cart->addItem(ProductFactory::new()->create());
        Checkout::setCart($cart);
        $this->completeCheckout($this->shippingMethod()->id);

        $order = (new OrderFactory(new NanoIdGenerator()))->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertEquals($channel->id, $order->fresh()->channel_id);
    }

    #[Test] public function the_order_has_no_channel_if_neither_the_cart_has_one_nor_there_is_a_current_channel()
    {
        Cart::addItem(ProductFactory::new()->create());
        Checkout::setCart(Cart::getFacadeRoot());
        $this->completeCheckout($this->shippingMethod()->id);

        $order = (new OrderFactory(new NanoIdGenerator()))->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertNull($order->fresh()->channel_id);
    }

    #[Test] public function the_order_gets_the_current_channel_if_the_cart_has_no_channel()
    {
        Cart::addItem(ProductFactory::new()->create());
        Checkout::setCart(Cart::getFacadeRoot());
        $this->completeCheckout($this->shippingMethod()->id);
        $this->assertNull(Cart::model()->channel_id);

        $channel = Channel::create(['name' => 'Web']);
        app(ChannelContext::class)->set($channel);
        $order = (new OrderFactory(new NanoIdGenerator()))->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertEquals($channel->id, $order->fresh()->channel_id);
    }

    #[Test] public function the_channel_of_the_cart_takes_precedence_over_the_current_channel()
    {
        $web = Channel::create(['name' => 'Web']);
        $cart = CartModel::create(['channel_id' => $web->id]);
        $cart->addItem(ProductFactory::new()->create());
        Checkout::setCart($cart);
        $this->completeCheckout($this->shippingMethod()->id);

        app(ChannelContext::class)->set(Channel::create(['name' => 'POS']));
        $order = (new OrderFactory(new NanoIdGenerator()))->createFromCheckout(Checkout::getFacadeRoot());

        $this->assertEquals($web->id, $order->fresh()->channel_id);
    }

    #[Test] public function orders_created_from_a_data_array_get_the_current_channel_if_no_channel_was_passed()
    {
        $channel = Channel::create(['name' => 'Web']);
        app(ChannelContext::class)->set($channel);

        $this->assertEquals($channel->id, $this->createOrderFromDataArray([])->channel_id);
    }

    #[Test] public function orders_created_from_a_data_array_have_no_channel_if_there_is_no_current_channel_and_none_was_passed()
    {
        $this->assertNull($this->createOrderFromDataArray([])->channel_id);
    }

    #[Test] public function the_channel_passed_in_the_data_array_takes_precedence_over_the_current_channel()
    {
        $web = Channel::create(['name' => 'Web']);
        $pos = Channel::create(['name' => 'POS']);
        app(ChannelContext::class)->set($web);

        $this->assertEquals($pos->id, $this->createOrderFromDataArray(['channel_id' => $pos->id])->channel_id);
    }

    #[Test] public function passing_null_as_channel_in_the_data_array_creates_an_order_without_a_channel_even_if_there_is_a_current_channel()
    {
        app(ChannelContext::class)->set(Channel::create(['name' => 'Web']));

        $this->assertNull($this->createOrderFromDataArray(['channel_id' => null])->channel_id);
    }

    private function createOrderFromDataArray(array $data): Order
    {
        return (new OrderFactory(new NanoIdGenerator()))
            ->createFromDataArray($data, [['product' => ProductFactory::new()->create()]])
            ->fresh();
    }

    private function shippingMethod(): ShippingMethod
    {
        return ShippingMethod::create([
            'name' => 'Delivery to your Door',
            'calculator' => FlatFeeCalculator::ID,
            'configuration' => ['cost' => 5],
        ]);
    }

    private function completeCheckout(int $useShippingMethodId): void
    {
        $data['billpayer'] = BillpayerFactory::new()->make()->toArray();
        $data['billpayer']['address'] = AddressFactory::new()->make(['country_id' => 'RU'])->toArray();
        $data['ship_to_billing_address'] = true;
        $data['shipping_method_id'] = $useShippingMethodId;

        Checkout::update($data);
    }
}
