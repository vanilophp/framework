<?php

declare(strict_types=1);

/**
 * Contains the SimpleShippingFee class.
 *
 * @copyright   Copyright (c) 2021 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2021-05-28
 *
 */

namespace Vanilo\Adjustments\Adjusters;

use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Contracts\Adjuster;
use Vanilo\Adjustments\Contracts\Adjustment;
use Vanilo\Adjustments\Models\AdjustmentProxy;
use Vanilo\Adjustments\Models\AdjustmentTypeProxy;
use Vanilo\Adjustments\Support\HasWriteableTitleAndDescription;
use Vanilo\Adjustments\Support\IsLockable;
use Vanilo\Adjustments\Support\IsNotIncluded;
use Vanilo\Adjustments\Support\ItemTaxes;

final class SimpleShippingFee implements Adjuster
{
    use HasWriteableTitleAndDescription;
    use IsLockable;
    use IsNotIncluded;

    public function __construct(
        private float $amount,
        private ?float $freeThreshold = null,
        private bool $thresholdExcludesTaxes = false,
    ) {
    }

    public static function reproduceFromAdjustment(Adjustment $adjustment): Adjuster
    {
        $data = $adjustment->getData();

        return new self(floatval($data['amount'] ?? 0), $data['freeThreshold'] ?? null, (bool) ($data['thresholdExcludesTaxes'] ?? false));
    }

    public function createAdjustment(Adjustable $adjustable): Adjustment
    {
        $adjustmentClass = AdjustmentProxy::modelClass();

        return new $adjustmentClass($this->getModelAttributes($adjustable));
    }

    public function recalculate(Adjustment $adjustment, Adjustable $adjustable): Adjustment
    {
        $adjustment->setAmount($this->calculateAmount($adjustable));

        return $adjustment;
    }

    private function calculateAmount(Adjustable $adjustable): float
    {
        $priceWithoutShippingFees = match ($this->thresholdExcludesTaxes) {
            false => $adjustable->preAdjustmentTotal() + $adjustable->adjustments()->exceptTypes(AdjustmentTypeProxy::SHIPPING())->total(),
            true => $this->totalWithoutShippingFeesAndTaxes($adjustable),
        };

        if (null !== $this->freeThreshold && $priceWithoutShippingFees >= $this->freeThreshold) {
            return 0;
        }

        return $this->amount;
    }

    private function totalWithoutShippingFeesAndTaxes(Adjustable $adjustable): float
    {
        $adjustments = $adjustable->adjustments();
        $taxes = ItemTaxes::totalOf($adjustable) + $adjustments->byType(AdjustmentTypeProxy::TAX())->total();

        return $adjustable->preAdjustmentTotal()
            + $adjustments->total()
            - $adjustments->byType(AdjustmentTypeProxy::SHIPPING())->total()
            - max(0, $taxes); // Negative means a tax deduction from gross prices, thus there's no tax left to exclude
    }

    private function getModelAttributes(Adjustable $adjustable): array
    {
        return [
            'type' => AdjustmentTypeProxy::SHIPPING(),
            'adjuster' => self::class,
            'origin' => null,
            'title' => $this->getTitle(),
            'description' => $this->getDescription(),
            'data' => ['amount' => $this->amount, 'freeThreshold' => $this->freeThreshold, 'thresholdExcludesTaxes' => $this->thresholdExcludesTaxes],
            'amount' => $this->calculateAmount($adjustable),
            'is_locked' => $this->isLocked(),
            'is_included' => $this->isIncluded(),
        ];
    }
}
