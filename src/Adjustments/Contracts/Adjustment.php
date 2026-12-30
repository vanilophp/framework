<?php

declare(strict_types=1);

/**
 * Contains the Adjustment interface.
 *
 * @copyright   Copyright (c) 2021 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2021-05-27
 *
 */

namespace Vanilo\Adjustments\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * @todo Vanilo 7 interface method candidates:
 * @method Model|null getSource()
 * @method self setSource(Model|null $source)
 * @method self setAdjustable(Adjustable $adjustable)
 */
interface Adjustment
{
    public function getType(): AdjustmentType;

    public function getAdjustable(): Adjustable;

    public function getAdjuster(): Adjuster;

    public function getOrigin(): ?string;

    public function getTitle(): string;

    public function getDescription(): ?string;

    public function getAmount(): float;

    public function setAmount(float $amount): void;

    public function getData(?string $key = null);

    /**
     * Adjustments that increase the total are called "charges".
     */
    public function isCharge(): bool;

    /**
     * Adjustments that decrease the total are called "credits".
     */
    public function isCredit(): bool;

    public function isIncluded(): bool;

    public function isNotIncluded(): bool;

    public function isLocked(): bool;

    public function lock(): void;

    public function unlock(): void;
}
