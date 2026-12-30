<?php

declare(strict_types=1);

namespace Vanilo\Foundation\Shipping\Method\Eligibility;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Vanilo\Checkout\Contracts\Checkout;
use Vanilo\Foundation\Shipping\WeightBasedShippingFeeCalculator;
use Vanilo\Shipment\Contracts\ShippingMethod;

/**
 * Leaves out the shipping methods with a weight based fee that have no price for the weight of the checkout
 */
class ShippingWeightChecker implements Checker
{
    public function onBuildQuery(Builder $shippingMethodQuery, Checkout $checkout): void
    {
    }

    public function filter(Collection $methods, Checkout $checkout): Collection
    {
        return $methods->filter(fn (ShippingMethod $method) => $this->isEligible($method, $checkout));
    }

    protected function isEligible(ShippingMethod $method, Checkout $checkout): bool
    {
        $calculator = $method->getCalculator();
        if (!$calculator instanceof WeightBasedShippingFeeCalculator) {
            return true;
        }

        return $calculator->canShip($checkout, $method->configuration());
    }
}
