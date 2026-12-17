<?php

declare(strict_types=1);

/**
 * Contains the ExampleGrossTaxEngine class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-17
 *
 */

namespace Vanilo\Foundation\Tests\Examples;

use Vanilo\Contracts\Address;
use Vanilo\Contracts\Billpayer;
use Vanilo\Taxes\Contracts\Taxable;
use Vanilo\Taxes\Contracts\TaxEngineDriver;
use Vanilo\Taxes\Contracts\TaxRate;
use Vanilo\Taxes\Models\TaxRateProxy;

/**
 * Test-only tax engine for gross-priced items:
 * it applies 19% that is included in the price
 */
class ExampleGrossTaxEngine implements TaxEngineDriver
{
    public const ID = 'example_gross';

    public static function getName(): string
    {
        return 'example gross';
    }

    public function resolveTaxRate(Taxable $taxable, ?Billpayer $billpayer = null, ?Address $shippingAddress = null): ?TaxRate
    {
        return TaxRateProxy::firstOrCreate([
            'rate' => 19,
            'name' => '19% incl.',
            'calculator' => 'default',
        ], ['configuration' => ['rate' => 19, 'included' => true]]);
    }
}
