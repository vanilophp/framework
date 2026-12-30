<?php

declare(strict_types=1);

namespace Vanilo\Foundation\Shipping\Method\Eligibility;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Vanilo\Checkout\Contracts\Checkout;
use Vanilo\Shipment\Models\ShippingMethodProxy;

class AvailableShippingMethods
{
    /** @var Checker[] */
    protected array $checkers = [];

    public function __construct(
        private Checkout $checkout,
    ) {
        $this->addCheck(new ShippingZoneChecker());
        $this->addCheck(new ShippingCategoryChecker());
        $this->addCheck(new ShippingWeightChecker());
    }

    public static function forCheckout(Checkout $checkout): self
    {
        return new static($checkout);
    }

    public function addCheck(Checker $checker): self
    {
        $this->checkers[] = $checker;

        return $this;
    }

    public function withoutZoneCheck(): self
    {
        return $this->withoutCheck(ShippingZoneChecker::class);
    }

    public function withoutCategoryCheck(): self
    {
        return $this->withoutCheck(ShippingCategoryChecker::class);
    }

    public function withoutWeightCheck(): self
    {
        return $this->withoutCheck(ShippingWeightChecker::class);
    }

    public function get(): Collection
    {
        $query = $this->getBaseQuery();
        foreach ($this->checkers as $checker) {
            $checker->onBuildQuery($query, $this->checkout);
        }

        $result = $query->get();

        foreach ($this->checkers as $checker) {
            $result = $checker->filter($result, $this->checkout);
        }

        return $result;
    }

    protected function getBaseQuery(): Builder
    {
        return ShippingMethodProxy::actives();
    }

    private function withoutCheck(string $checkerClass): self
    {
        foreach ($this->checkers as $key => $checker) {
            if ($checker instanceof $checkerClass) {
                unset($this->checkers[$key]);
                break;
            }
        }

        return $this;
    }
}
