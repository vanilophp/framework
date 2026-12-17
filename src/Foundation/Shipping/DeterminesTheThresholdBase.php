<?php

declare(strict_types=1);

/**
 * Contains the DeterminesTheThresholdBase trait.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-17
 *
 */

namespace Vanilo\Foundation\Shipping;

use Vanilo\Adjustments\Support\ItemTaxes;
use Vanilo\Checkout\Contracts\Checkout;
use Vanilo\Contracts\Buyable;
use Vanilo\Contracts\CheckoutSubject;

/**
 * Determines the amount that the free/discounted shipping thresholds get compared to.
 *
 * With the `vanilo.foundation.shipping_thresholds_exclude_taxes` config enabled, the taxes
 * that are added on top of the item prices (e.g. VAT in a net-priced shop) are excluded.
 */
trait DeterminesTheThresholdBase
{
    protected function thresholdsExcludeTaxes(): bool
    {
        return (bool) config('vanilo.foundation.shipping_thresholds_exclude_taxes', false);
    }

    private function itemsTotal(?object $subject): ?float
    {
        if (null === $subject) {
            return null;
        }

        if (method_exists($subject, 'itemsTotal')) {
            $result = $subject->itemsTotal();
        } elseif ($subject instanceof CheckoutSubject) {
            $result = $subject->getItems()->sum('total');
        } elseif ($subject instanceof Buyable) {
            return $subject->getPrice();
        } else {
            return null;
        }

        if ($this->thresholdsExcludeTaxes()) {
            $result -= ItemTaxes::totalOf($subject instanceof Checkout ? $subject->getCart() : $subject);
        }

        return $result;
    }
}
