<?php

declare(strict_types=1);

/**
 * Contains the CartChannelTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo Srl
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-28
 *
 */

namespace Vanilo\Foundation\Tests;

use PHPUnit\Framework\Attributes\Test;
use Vanilo\Foundation\Models\Cart;
use Vanilo\Foundation\Models\Channel;

class CartChannelTest extends TestCase
{
    #[Test] public function the_channel_is_null_by_default()
    {
        $cart = Cart::create();

        $this->assertNull($cart->fresh()->channel_id);
        $this->assertNull($cart->channel);
    }

    #[Test] public function a_channel_can_be_assigned_to_a_cart()
    {
        $channel = Channel::create(['name' => 'Webshop']);
        $cart = Cart::create(['channel_id' => $channel->id]);

        $cart = $cart->fresh();
        $this->assertEquals($channel->id, $cart->channel_id);
        $this->assertInstanceOf(Channel::class, $cart->channel);
        $this->assertEquals('Webshop', $cart->channel->name);
    }

    #[Test] public function the_channel_can_be_associated_via_the_relationship()
    {
        $channel = Channel::create(['name' => 'Mobile App']);
        $cart = Cart::create();

        $cart->channel()->associate($channel);
        $cart->save();

        $this->assertEquals($channel->id, $cart->fresh()->channel_id);
    }

    #[Test] public function carts_can_be_filtered_by_a_channel_model()
    {
        $web = Channel::create(['name' => 'Web']);
        $pos = Channel::create(['name' => 'POS']);

        $webCart1 = Cart::create(['channel_id' => $web->id]);
        $webCart2 = Cart::create(['channel_id' => $web->id]);
        $posCart = Cart::create(['channel_id' => $pos->id]);
        $noChannelCart = Cart::create();

        $webCarts = Cart::inChannel($web)->get();
        $this->assertCount(2, $webCarts);
        $this->assertEqualsCanonicalizing([$webCart1->id, $webCart2->id], $webCarts->pluck('id')->all());

        $posCarts = Cart::inChannel($pos)->get();
        $this->assertCount(1, $posCarts);
        $this->assertEquals($posCart->id, $posCarts->first()->id);

        $this->assertNotContains($noChannelCart->id, Cart::inChannel($web)->pluck('id'));
        $this->assertNotContains($noChannelCart->id, Cart::inChannel($pos)->pluck('id'));
    }

    #[Test] public function carts_can_be_filtered_by_a_channel_id()
    {
        $web = Channel::create(['name' => 'Web']);
        $pos = Channel::create(['name' => 'POS']);

        Cart::create(['channel_id' => $web->id]);
        $posCart = Cart::create(['channel_id' => $pos->id]);

        $result = Cart::inChannel($pos->id)->get();
        $this->assertCount(1, $result);
        $this->assertEquals($posCart->id, $result->first()->id);

        $result = Cart::inChannel((string) $pos->id)->get();
        $this->assertCount(1, $result);
        $this->assertEquals($posCart->id, $result->first()->id);
    }

    #[Test] public function the_channel_scope_returns_nothing_when_no_cart_is_in_the_given_channel()
    {
        $web = Channel::create(['name' => 'Web']);
        $empty = Channel::create(['name' => 'Empty']);

        Cart::create(['channel_id' => $web->id]);
        Cart::create();

        $this->assertCount(0, Cart::inChannel($empty)->get());
    }

    #[Test] public function the_channel_scope_can_be_combined_with_other_conditions()
    {
        $web = Channel::create(['name' => 'Web']);
        $pos = Channel::create(['name' => 'POS']);

        Cart::create(['channel_id' => $web->id, 'user_id' => 1]);
        $target = Cart::create(['channel_id' => $web->id, 'user_id' => 2]);
        Cart::create(['channel_id' => $pos->id, 'user_id' => 2]);

        $result = Cart::inChannel($web)->where('user_id', 2)->get();

        $this->assertCount(1, $result);
        $this->assertEquals($target->id, $result->first()->id);
    }
}
