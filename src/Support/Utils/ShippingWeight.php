<?php

declare(strict_types=1);

/**
 * Contains the ShippingWeight class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Support\Utils;

use Vanilo\Contracts\Buyable;
use Vanilo\Contracts\CheckoutSubject;
use Vanilo\Contracts\CheckoutSubjectItem;
use Vanilo\Contracts\Sale;
use Vanilo\Contracts\SaleItem;
use Vanilo\Contracts\Shippable;
use Vanilo\Contracts\ShippableItem;

final class ShippingWeight
{
    /**
     * Returns the weight of a checkout, cart, order or product, or null if the subject is something else.
     * The result has the same unit as the weight of the products, there is no conversion between units.
     */
    public static function of(?object $subject): ?float
    {
        return match (true) {
            $subject instanceof Shippable => $subject->weight(),
            $subject instanceof CheckoutSubject, $subject instanceof Sale => self::ofItems($subject->getItems()),
            $subject instanceof Buyable => floatval($subject->weight ?? 0),
            default => null,
        };
    }

    /** @param iterable<CheckoutSubjectItem|SaleItem> $items */
    private static function ofItems(iterable $items): float
    {
        $result = 0.0;
        foreach ($items as $item) {
            // Null means unknown, which is the default for products without a shipping category, so those must count
            if (method_exists($item, 'isShippable') && false === $item->isShippable()) {
                continue;
            }

            $result += $item->getQuantity() * self::ofOneUnit($item);
        }

        return round($result, 4); // Product weights have 4 decimals; without rounding 3 x 0.1 would be more than 0.3
    }

    private static function ofOneUnit(CheckoutSubjectItem|SaleItem $item): float
    {
        if ($item instanceof ShippableItem) {
            return $item->weight();
        }

        // Items can have their own weight, see the `vanilo.cart.extra_product_attributes` config option
        return floatval($item->weight ?? $item->getBuyable()->weight ?? 0);
    }
}
