<?php

declare(strict_types=1);

/**
 * Contains the WeightRanges class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Foundation\Shipping;

use Illuminate\Support\Arr;

/**
 * The price list of the weight based shipping fee
 *
 * A range includes its upper limit, therefore with the ranges 0-1 and 1-2, the weight of 1 belongs to the first one.
 * If there is a gap between two ranges, e.g. 0-1 and 1.01-2, then the weights in the gap belong to the heavier range.
 */
final class WeightRanges
{
    /** @var array<array{min: float, max: float|null, price: float}> From the lightest to the heaviest; null is unlimited */
    private array $ranges;

    public function __construct(array $ranges)
    {
        $this->ranges = array_map(fn (array $range) => [
            'min' => floatval($range['min']),
            'max' => isset($range['max']) ? floatval($range['max']) : null,
            'price' => floatval($range['price']),
        ], $ranges);

        usort($this->ranges, fn (array $a, array $b) => $a['min'] <=> $b['min']);
    }

    /** Overlapping ranges are ambiguous, as there would be more than one price for the same weight */
    public function areValid(): bool
    {
        $previousMax = 0;
        foreach ($this->ranges as $range) {
            $max = $range['max'] ?? INF;
            if ($range['min'] < $previousMax || $max <= $range['min']) {
                return false;
            }
            $previousMax = $max;
        }

        return true;
    }

    public function cover(float $weight): bool
    {
        return $weight >= Arr::first($this->ranges)['min'] && $weight <= (Arr::last($this->ranges)['max'] ?? INF);
    }

    /** Weights that aren't covered get the price of the closest range. They must never become free of charge */
    public function priceFor(float $weight): float
    {
        foreach ($this->ranges as $range) {
            if ($weight <= ($range['max'] ?? INF)) {
                return $range['price'];
            }
        }

        return Arr::last($this->ranges)['price'];
    }

    public function toArray(): array
    {
        return $this->ranges;
    }
}
