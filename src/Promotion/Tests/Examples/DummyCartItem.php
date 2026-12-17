<?php

declare(strict_types=1);

namespace Vanilo\Promotion\Tests\Examples;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Contracts\AdjustmentCollection;
use Vanilo\Adjustments\Support\ArrayAdjustmentCollection;
use Vanilo\Cart\Contracts\Cart;
use Vanilo\Cart\Contracts\CartItem;
use Vanilo\Contracts\Buyable;
use Vanilo\Contracts\Schematized;

class DummyCartItem implements CartItem, Adjustable
{
    private ArrayAdjustmentCollection $adjustments;

    public function __construct(
        private float $preAdjustmentsTotal,
        private int $quantity
    ) {
        $this->adjustments = new ArrayAdjustmentCollection($this);
    }

    public function getCart(): Cart
    {
        return new DummyCart();
    }

    public function preAdjustmentTotal(): float
    {
        return $this->preAdjustmentsTotal;
    }

    public function invalidateAdjustments(): void
    {
        //
    }

    public function adjustments(): AdjustmentCollection
    {
        return $this->adjustments;
    }

    public function adjustmentsRelation(): MorphMany
    {
        //
    }

    public function recalculateAdjustments(): void
    {
        //
    }

    public function getBuyable(): Buyable
    {
        //
    }

    public function isShippable(): ?bool
    {
        return true;
    }

    public function hasParent(): bool
    {
        return false;
    }

    public function getParent(): ?self
    {
        return null;
    }

    public function hasChildItems(): bool
    {
        return false;
    }

    public function getChildItems(): Collection
    {
        return collect();
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function total(): float
    {
        //
    }

    public function configuration(): ?array
    {
        //
    }

    public function hasConfiguration(): bool
    {
        //
    }

    public function doesntHaveConfiguration(): bool
    {
        //
    }

    public function getConfigurationSchema(): ?Schematized
    {
        //
    }
}
