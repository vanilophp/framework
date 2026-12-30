<?php

declare(strict_types=1);

/**
 * Contains the ShippingWeightTest class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Support\Tests;

use ArrayIterator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Vanilo\Contracts\Buyable;
use Vanilo\Contracts\CheckoutSubject;
use Vanilo\Contracts\CheckoutSubjectItem;
use Vanilo\Contracts\Sale;
use Vanilo\Contracts\SaleItem;
use Vanilo\Contracts\Shippable;
use Vanilo\Support\Tests\Dummies\HeyBuyMe;
use Vanilo\Support\Tests\Dummies\ShippableCartItem;
use Vanilo\Support\Utils\ShippingWeight;

class ShippingWeightTest extends TestCase
{
    #[Test] public function it_is_null_if_the_subject_can_not_have_a_weight()
    {
        $this->assertNull(ShippingWeight::of(null));
        $this->assertNull(ShippingWeight::of(new stdClass()));
    }

    #[Test] public function it_is_the_weight_told_by_shippable_subjects()
    {
        $this->assertSame(3.5, ShippingWeight::of($this->createConfiguredStub(Shippable::class, ['weight' => 3.5])));
    }

    #[Test] public function it_is_the_weight_of_one_piece_if_the_subject_is_a_product()
    {
        $this->assertSame(1.25, ShippingWeight::of($this->product(1.25)));
        $this->assertSame(0.0, ShippingWeight::of($this->product(null)));
        $this->assertSame(0.0, ShippingWeight::of(new HeyBuyMe()));
    }

    #[Test] public function it_is_the_total_weight_of_the_cart_items()
    {
        $this->assertSame(3.2, $this->weightOfCartWith(
            $this->cartItem($this->product(1.2), 1),
            $this->cartItem($this->product(0.5), 4),
        ));
    }

    #[Test] public function it_is_the_total_weight_of_the_order_items()
    {
        $order = $this->createConfiguredStub(Sale::class, ['getItems' => new ArrayIterator([
            $this->createConfiguredStub(SaleItem::class, ['getBuyable' => $this->product(1.2), 'getQuantity' => 1.0]),
            $this->createConfiguredStub(SaleItem::class, ['getBuyable' => $this->product(0.5), 'getQuantity' => 4.0]),
        ])]);

        $this->assertSame(3.2, ShippingWeight::of($order));
    }

    #[Test] public function an_empty_cart_has_zero_weight()
    {
        $this->assertSame(0.0, $this->weightOfCartWith());
    }

    #[Test] public function it_has_no_floating_point_errors()
    {
        $this->assertNotSame(0.3, 3 * 0.1);
        $this->assertSame(0.3, $this->weightOfCartWith($this->cartItem($this->product(0.1), 3)));
    }

    #[Test] public function products_without_a_weight_count_as_zero()
    {
        $this->assertSame(2.0, $this->weightOfCartWith(
            $this->cartItem($this->product(2)),
            $this->cartItem($this->product(null)),
            $this->cartItem(new HeyBuyMe()),
        ));
    }

    #[Test] public function only_the_items_explicitly_marked_as_not_shippable_are_left_out()
    {
        $this->assertSame(3.0, $this->weightOfCartWith(
            $this->cartItem($this->product(1), isShippable: true),
            $this->cartItem($this->product(2), isShippable: null),
            $this->cartItem($this->product(4), isShippable: false),
        ));
    }

    #[Test] public function shippable_items_can_tell_their_own_weight()
    {
        $item = $this->createConfiguredStub(ShippableCartItem::class, [
            'getBuyable' => $this->product(1),
            'getQuantity' => 2,
            'isShippable' => true,
            'weight' => 1.75,
        ]);

        $this->assertSame(3.5, $this->weightOfCartWith($item));
    }

    private function weightOfCartWith(CheckoutSubjectItem ...$items): ?float
    {
        return ShippingWeight::of($this->createConfiguredStub(CheckoutSubject::class, ['getItems' => collect($items)]));
    }

    private function cartItem(Buyable $product, int $quantity = 1, ?bool $isShippable = null): CheckoutSubjectItem
    {
        return $this->createConfiguredStub(CheckoutSubjectItem::class, [
            'getBuyable' => $product,
            'getQuantity' => $quantity,
            'isShippable' => $isShippable,
        ]);
    }

    private function product(?float $weight): Buyable
    {
        return new class ($weight) extends HeyBuyMe {
            public function __construct(
                public ?float $weight,
            ) {
            }
        };
    }
}
