<?php

declare(strict_types=1);

namespace Vanilo\Promotion\Tests\Examples;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Vanilo\Cart\Contracts\Cart;
use Vanilo\Cart\Contracts\CartItem;
use Vanilo\Cart\Contracts\CartState;
use Vanilo\Contracts\Buyable;

class DummyCart implements Cart
{
    public function __construct(
        private int $itemCount = 5,
        private float $itemsTotal = 0,
    ) {
    }

    public function addItem(Buyable $product, float|int $qty = 1, array $params = [], bool $forceNewItem = false): CartItem
    {
        //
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
        //
    }

    public function itemCount(): int
    {
        return $this->itemCount;
    }

    public function getUser(): ?Authenticatable
    {
        //
    }

    public function setUser(int|Authenticatable|string|null $user): void
    {
        //
    }

    public function getState(): ?CartState
    {
        return null;
    }

    public function getItems(): Collection
    {
        return collect();
    }

    public function getRootItems(): Collection
    {
        return collect();
    }

    public function itemsTotal(): float
    {
        return $this->itemsTotal;
    }

    public function total(): float
    {
        //
    }
}
