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
     * Returns the sum of the tax adjustments of the subject's items that aren't included
     * in the item prices, i.e., the taxes that get added on top of the net prices. It
     * returns zero if the subject has no items, or if its items aren't adjustable.
     */
    public static function totalOf(?object $subject): float
    {
        if (null === $subject || !method_exists($subject, 'getItems')) {
            return 0.0;
        }

        $result = 0.0;
        foreach ($subject->getItems() ?? [] as $item) {
            if ($item instanceof Adjustable) {
                $result += $item->adjustments()->byType(AdjustmentTypeProxy::TAX())->total();
            }
        }

        return $result;
    }
}
