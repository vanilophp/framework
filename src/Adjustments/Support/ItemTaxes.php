<?php

declare(strict_types=1);

/**
 * Contains the ItemTaxes class.
 *
 * @copyright   Copyright (c) 2026 Vanilo Srl
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-17
 *
 */

namespace Vanilo\Adjustments\Support;

use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Models\AdjustmentTypeProxy;

final class ItemTaxes
{
    /**
     * Returns the sum of the taxes that get added on top of the (net) prices of the subject's items.
     * Taxes that are included in the prices don't count, and neither do the tax deductions from gross
     * prices, since the total of such an item is already free of taxes. It returns zero if the subject
     * has no items, or if its items aren't adjustable.
     */
    public static function totalOf(?object $subject): float
    {
        if (null === $subject || !method_exists($subject, 'getItems')) {
            return 0.0;
        }

        $result = 0.0;
        foreach ($subject->getItems() ?? [] as $item) {
            if ($item instanceof Adjustable) {
                $taxes = $item->adjustments()->byType(AdjustmentTypeProxy::TAX())->total();
                // Having the same sign means that the tax increases the price. The opposite is a deduction
                if ($taxes * $item->preAdjustmentTotal() > 0) {
                    $result += $taxes;
                }
            }
        }

        return $result;
    }
}
