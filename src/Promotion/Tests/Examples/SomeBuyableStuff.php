<?php

declare(strict_types=1);

namespace Vanilo\Promotion\Tests\Examples;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Vanilo\Contracts\Buyable;

class SomeBuyableStuff implements Buyable
{
    public function __construct(
        public string|int $id,
        public string $name,
        public float $price,
    ) {
    }

    public function getId(): string|int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getOriginalPrice(): ?float
    {
        return null;
    }

    public function hasAHigherOriginalPrice(): bool
    {
        return false;
    }

    public function addSale(Carbon $date, float|int $units = 1): void
    {
        //
    }

    public function removeSale(float|int $units = 1): void
    {
        //
    }

    public function morphTypeName(): string
    {
        //
    }

    public function hasImage(): bool
    {
        //
    }

    public function imageCount(): int
    {
        //
    }

    public function getThumbnailUrl(): ?string
    {
        //
    }

    public function getThumbnailUrls(): Collection
    {
        //
    }

    public function getImageUrl(string $variant = ''): ?string
    {
        //
    }

    public function getImageUrls(string $variant = ''): Collection
    {
        //
    }
}
