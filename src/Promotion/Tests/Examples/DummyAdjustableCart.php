<?php

declare(strict_types=1);

namespace Vanilo\Promotion\Tests\Examples;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Contracts\AdjustmentCollection;
use Vanilo\Adjustments\Support\ArrayAdjustmentCollection;
use Vanilo\Cart\Contracts\Cart;
use Vanilo\Cart\Contracts\CartItem;
use Vanilo\Cart\Contracts\CartState;
use Vanilo\Contracts\Buyable;

class DummyAdjustableCart implements Cart, Adjustable
{
    private array $items = [];

    public function __construct(
        private float $preAdjustmentTotal
    ) {
    }

    public function preAdjustmentTotal(): float
    {
        return $this->preAdjustmentTotal;
    }

    public function invalidateAdjustments(): void
    {
        //
    }

    public function adjustments(): AdjustmentCollection
    {
        return new ArrayAdjustmentCollection($this);
    }

    public function adjustmentsRelation(): MorphMany
    {
        //
    }

    public function recalculateAdjustments(): void
    {
        //
    }

    public function getState(): ?CartState
    {
        return null;
    }

    public function addItem(Buyable $product, float|int $qty = 1, array $params = [], bool $forceNewItem = false): CartItem
    {
        $item = new DummyCartItem($qty * $product->getPrice(), $qty);
        $this->items[] = $item;

        return $item;
    }

    public function addSubItem(CartItem $parent, Buyable $product, float|int $qty = 1, array $params = []): CartItem
    {
        //
    }

    public function removeItem(CartItem $item): void
    {
        //
    }

    public function removeProduct(Buyable $product): void
    {
        //
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function itemCount(): int
    {
        return count($this->items);
    }

    public function getUser(): ?Authenticatable
    {
        return null;
    }

    public function setUser(int|Authenticatable|string|null $user): void
    {
        //
    }

    public function getItems(): Collection
    {
        return collect($this->items);
    }

    public function getRootItems(): Collection
    {
        return collect(array_filter($this->items, fn (DummyCartItem $item) => !$item->hasParent()));
    }

    public function itemsTotal(): float
    {
        return 0;
    }

    public function total(): float
    {
        return 0;
    }
}
