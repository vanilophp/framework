<?php

declare(strict_types=1);

/**
 * Contains the WeightBasedShippingFeeCalculator class.
 *
 * @copyright   Copyright (c) 2026 Vanilo UG
 * @author      Attila Fulop
 * @license     MIT
 * @since       2026-12-30
 *
 */

namespace Vanilo\Foundation\Shipping;

use Nette\Schema\Expect;
use Nette\Schema\Processor;
use Nette\Schema\Schema;
use Nette\Schema\ValidationException;
use Vanilo\Contracts\Buyable;
use Vanilo\Shipment\Contracts\ShippingFeeCalculator;
use Vanilo\Shipment\Exceptions\InvalidShippingConfigurationException;
use Vanilo\Shipment\Models\ShippingFee;
use Vanilo\Support\Utils\ShippingWeight;

/**
 * The `min` and `max` values of the ranges are in the same unit as the weight of the products
 */
class WeightBasedShippingFeeCalculator implements ShippingFeeCalculator
{
    public const ID = 'weight_based_fee';

    public static function getName(): string
    {
        return __('Weight based shipping fee');
    }

    public function getAdjuster(?array $configuration = null): ?object
    {
        $adjuster = new WeightBasedShippingFee($this->toRanges($configuration));
        $adjuster->setTitle($configuration['title'] ?? __('Shipping fee'));

        return $adjuster;
    }

    public function calculate(?object $subject = null, ?array $configuration = null): ShippingFee
    {
        $ranges = $this->toRanges($configuration);
        $weight = ShippingWeight::of($subject);

        // A product alone is always an estimate, since its quantity and the rest of the order isn't known
        $isEstimate = null === $weight || $subject instanceof Buyable || !$ranges->cover($weight);

        return new ShippingFee($ranges->priceFor($weight ?? 0), $isEstimate);
    }

    /** Returns false if the subject is too heavy (or too light) for the configured ranges */
    public function canShip(object $subject, ?array $configuration = null): bool
    {
        return $this->toRanges($configuration)->cover(ShippingWeight::of($subject) ?? 0);
    }

    public function getSchema(): Schema
    {
        return Expect::structure([
            'title' => Expect::string(__('Shipping fee'))->nullable(),
            'ranges' => Expect::arrayOf(
                Expect::structure([
                    'min' => Expect::type('numeric')->required(),
                    'max' => Expect::type('numeric')->nullable(),
                    'price' => Expect::type('numeric')->required(),
                ])->castTo('array')
            )
            ->assert(
                fn (array $ranges) => (new WeightRanges($ranges))->areValid(),
                __('Ranges must not be negative, must not overlap, and their max must be higher than their min.')
            )
            ->required()
            ->min(1),
        ])->otherItems()->castTo('array');
    }

    public function getSchemaSample(?array $mergeWith = null): array
    {
        return [
            'title' => __('Shipping fee'),
            'ranges' => [
                ['min' => 0, 'max' => 1, 'price' => 4.99],
                ['min' => 1, 'max' => 2, 'price' => 6.99],
                ['min' => 2, 'max' => 5, 'price' => 9.99],
                ['min' => 5, 'max' => 10, 'price' => 14.99],
            ],
        ];
    }

    private function toRanges(?array $configuration): WeightRanges
    {
        try {
            $configuration = (new Processor())->process($this->getSchema(), $configuration ?? []);
        } catch (ValidationException $e) {
            throw new InvalidShippingConfigurationException('The shipping fee can not be calculated. ' . $e->getMessage(), previous: $e);
        }

        return new WeightRanges($configuration['ranges']);
    }
}
