<?php

declare(strict_types=1);

/**
 * Contains the CartItemQuantityTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-29
 *
 */

namespace Vanilo\Cart\Tests;

use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use Vanilo\Cart\Exceptions\InvalidCartItemQuantityException;
use Vanilo\Cart\Facades\Cart;
use Vanilo\Cart\Models\CartItem;
use Vanilo\Cart\Tests\Dummies\Product;
use Vanilo\Cart\Tests\Factories\ProductFactory;
use Vanilo\Cart\Tests\Factories\UserFactory;

class CartItemQuantityTest extends TestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = ProductFactory::new()->create();
    }

    #[Test] public function a_product_can_not_be_added_with_a_negative_quantity()
    {
        try {
            Cart::addItem($this->product, -1);
            $this->fail('Adding a negative quantity should have thrown an exception');
        } catch (InvalidCartItemQuantityException) {
            $this->assertEquals(0, CartItem::count());
        }
    }

    #[Test] public function the_quantity_of_an_existing_item_can_not_be_changed_to_negative()
    {
        $item = Cart::addItem($this->product, 2);

        try {
            $item->quantity = -3;
            $item->save();
            $this->fail('Saving a negative quantity should have thrown an exception');
        } catch (InvalidCartItemQuantityException) {
            $this->assertEquals(2, $item->fresh()->quantity);
        }
    }

    #[Test] public function the_quantity_can_be_decreased_by_adding_a_negative_amount()
    {
        Cart::addItem($this->product, 3);
        $item = Cart::addItem($this->product, -1);

        $this->assertEquals(2, $item->fresh()->quantity);
    }

    #[Test] public function the_quantity_can_not_be_decreased_below_zero()
    {
        $item = Cart::addItem($this->product, 3);

        try {
            Cart::addItem($this->product, -4);
            $this->fail('Decreasing the quantity below zero should have thrown an exception');
        } catch (InvalidCartItemQuantityException) {
            $this->assertEquals(3, $item->fresh()->quantity);
        }
    }

    #[Test] public function the_quantity_can_be_set_to_zero()
    {
        $item = Cart::addItem($this->product, 3);

        $item->update(['quantity' => 0]);

        $this->assertEquals(0, $item->fresh()->quantity);
    }

    #[Test] public function other_fields_of_items_already_having_a_negative_quantity_can_be_saved()
    {
        $item = $this->createItemWithNegativeQuantity($this->product);

        $item->update(['price' => 77]);

        $this->assertEquals(77, $item->fresh()->price);
    }

    #[Test] public function adding_a_product_having_a_negative_quantity_in_the_cart_starts_from_zero()
    {
        $this->createItemWithNegativeQuantity($this->product);

        $item = Cart::addItem($this->product, 2);

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertCount(1, Cart::getItems());
    }

    #[Test] public function items_with_negative_quantity_are_skipped_when_merging_carts_at_login()
    {
        config(['vanilo.cart.preserve_for_user' => true, 'vanilo.cart.merge_duplicates' => true]);
        $user = UserFactory::new()->create();
        [$valid, $current] = [ProductFactory::new()->create(), ProductFactory::new()->create()];

        $this->be($user);
        Cart::addItem($valid, 2);
        $this->createItemWithNegativeQuantity($this->product);

        Auth::logout();
        $this->flushSession();
        Cart::addItem($current, 1);
        $this->be($user);

        $this->assertEquals(
            [$current->id => 1, $valid->id => 2],
            Cart::getItems()->pluck('quantity', 'product_id')->all(),
        );
    }

    /** Simulates an item that was saved before negative quantities were refused */
    private function createItemWithNegativeQuantity(Product $product): CartItem
    {
        $item = Cart::addItem($product, 1);
        CartItem::whereKey($item->id)->toBase()->update(['quantity' => -3]);
        Cart::fresh();

        return $item->fresh();
    }
}
