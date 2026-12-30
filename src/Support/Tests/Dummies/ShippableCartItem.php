<?php

declare(strict_types=1);

/**
 * Contains the ShippableCartItem interface.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Support\Tests\Dummies;

use Vanilo\Contracts\CheckoutSubjectItem;
use Vanilo\Contracts\ShippableItem;

interface ShippableCartItem extends CheckoutSubjectItem, ShippableItem
{
}
