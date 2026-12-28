<?php

declare(strict_types=1);

namespace Vanilo\Foundation\Tests;

use Konekt\User\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Foundation\Models\Cart as CartModel;
use Vanilo\Foundation\Models\Channel;
use Vanilo\Foundation\Models\Product;
use Vanilo\Foundation\Tests\Factories\ProductFactory;

class CartChannelContextTest extends TestCase
{
    private User $user;

    private Channel $web;

    private Channel $pos;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'vanilo.cart.preserve_for_user' => true,
            'vanilo.cart.merge_duplicates' => true,
        ]);

        $this->user = User::create(['name' => 'Shopper', 'email' => 'shopper@example.org', 'password' => 'secret']);
        $this->web = Channel::create(['name' => 'Web']);
        $this->pos = Channel::create(['name' => 'POS']);
    }

    #[Test] public function new_carts_belong_to_the_current_channel()
    {
        $this->context()->set($this->web);

        Cart::addItem($this->product());

        $this->assertEquals($this->web->id, Cart::model()->fresh()->channel_id);
    }

    #[Test] public function new_carts_have_no_channel_if_there_is_no_current_channel()
    {
        Cart::addItem($this->product());

        $this->assertNull(Cart::model()->fresh()->channel_id);
    }

    #[Test] public function an_explicitly_given_channel_takes_precedence_over_the_current_channel()
    {
        $this->context()->set($this->web);

        $cart = CartModel::create(['channel_id' => $this->pos->id]);

        $this->assertEquals($this->pos->id, $cart->fresh()->channel_id);
    }

    #[Test] public function the_channel_of_existing_carts_does_not_change_when_saving_them_in_another_channel()
    {
        $this->context()->set($this->web);
        $cart = CartModel::create();

        $this->context()->set($this->pos);
        $cart->setUser($this->user);
        $cart->save();

        $this->assertEquals($this->web->id, $cart->fresh()->channel_id);
    }

    #[Test] public function the_users_cart_gets_restored_in_the_same_channel()
    {
        $webCart = $this->leaveACartBehind($this->web, $this->product());

        $this->context()->set($this->web);
        $this->be($this->user);

        $this->assertEquals($webCart->id, Cart::model()->id);
    }

    #[Test] public function the_users_cart_does_not_get_restored_in_another_channel()
    {
        $this->leaveACartBehind($this->web, $this->product());

        $this->context()->set($this->pos);
        $this->be($this->user);

        $this->assertTrue(Cart::doesNotExist());
    }

    #[Test] public function the_cart_of_the_current_channel_gets_restored_even_if_another_channel_has_a_newer_one()
    {
        $webCart = $this->leaveACartBehind($this->web, $this->product());
        $this->travel(1)->hour();
        $this->leaveACartBehind($this->pos, $this->product());

        $this->context()->set($this->web);
        $this->be($this->user);

        $this->assertEquals($webCart->id, Cart::model()->id);
    }

    #[Test] public function the_users_carts_get_merged_within_the_same_channel()
    {
        [$previous, $current] = [$this->product(), $this->product()];
        $webCart = $this->leaveACartBehind($this->web, $previous);

        $this->context()->set($this->web);
        Cart::addItem($current);
        $this->be($this->user);

        $this->assertEqualsCanonicalizing([$previous->id, $current->id], Cart::getItems()->pluck('product_id')->all());
        $this->assertNull(CartModel::find($webCart->id));
    }

    #[Test] public function the_users_carts_do_not_get_merged_across_channels()
    {
        [$previous, $current] = [$this->product(), $this->product()];
        $webCart = $this->leaveACartBehind($this->web, $previous);

        $this->context()->set($this->pos);
        Cart::addItem($current);
        $this->be($this->user);

        $this->assertEquals([$current->id], Cart::getItems()->pluck('product_id')->all());
        $this->assertCount(1, CartModel::find($webCart->id)->items);
    }

    #[Test] public function carts_without_a_channel_do_not_get_merged_into_a_channels_cart()
    {
        [$previous, $current] = [$this->product(), $this->product()];
        $cartWithoutChannel = $this->leaveACartBehind(null, $previous);

        $this->context()->set($this->web);
        Cart::addItem($current);
        $this->be($this->user);

        $this->assertEquals([$current->id], Cart::getItems()->pluck('product_id')->all());
        $this->assertNotNull(CartModel::find($cartWithoutChannel->id));
    }

    #[Test] public function a_channels_cart_does_not_get_restored_if_there_is_no_current_channel()
    {
        $this->leaveACartBehind($this->web, $this->product());

        $this->context()->forget();
        $this->be($this->user);

        $this->assertTrue(Cart::doesNotExist());
    }

    #[Test] public function a_channels_cart_does_not_get_merged_if_there_is_no_current_channel()
    {
        [$previous, $current] = [$this->product(), $this->product()];
        $webCart = $this->leaveACartBehind($this->web, $previous);

        $this->context()->forget();
        Cart::addItem($current);
        $this->be($this->user);

        $this->assertEquals([$current->id], Cart::getItems()->pluck('product_id')->all());
        $this->assertCount(1, CartModel::find($webCart->id)->items);
    }

    #[Test] public function carts_without_a_channel_get_restored_if_there_is_no_current_channel()
    {
        $cart = $this->leaveACartBehind(null, $this->product());

        $this->context()->forget();
        $this->be($this->user);

        $this->assertEquals($cart->id, Cart::model()->id);
    }

    #[Test] public function carts_without_a_channel_get_merged_if_there_is_no_current_channel()
    {
        [$previous, $current] = [$this->product(), $this->product()];
        $cart = $this->leaveACartBehind(null, $previous);

        $this->context()->forget();
        Cart::addItem($current);
        $this->be($this->user);

        $this->assertEqualsCanonicalizing([$previous->id, $current->id], Cart::getItems()->pluck('product_id')->all());
        $this->assertNull(CartModel::find($cart->id));
    }

    #[Test] public function the_carts_of_a_user_can_be_queried_regardless_of_the_current_channel()
    {
        $this->leaveACartBehind($this->web, $this->product());
        $this->leaveACartBehind($this->pos, $this->product());

        $this->context()->set($this->web);

        $this->assertCount(2, CartModel::ofUser($this->user)->get());
        $this->assertCount(2, CartModel::all());
    }

    private function context(): ChannelContext
    {
        return $this->app->make(ChannelContext::class);
    }

    private function product(): Product
    {
        return ProductFactory::new()->create();
    }

    /** Simulates that the user has put a product in the cart from another device */
    private function leaveACartBehind(?Channel $channel, Product $product): CartModel
    {
        $this->context()->set($channel);
        $cart = CartModel::create(['user_id' => $this->user->id]);
        $cart->addItem($product);

        return $cart;
    }
}
