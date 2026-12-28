<?php

declare(strict_types=1);

/**
 * Contains the Cart class.
 *
 * @copyright   Copyright (c) 2022 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2022-03-25
 *
 */

namespace Vanilo\Foundation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vanilo\Adjustments\Contracts\Adjustable;
use Vanilo\Adjustments\Models\AdjustmentTypeProxy;
use Vanilo\Adjustments\Support\HasAdjustmentsViaRelation;
use Vanilo\Adjustments\Support\RecalculatesAdjustments;
use Vanilo\Cart\Models\Cart as BaseCart;
use Vanilo\Channel\Contracts\Channel as ChannelContract;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Channel\Models\ChannelProxy;

/**
 * @property int|null $channel_id
 *
 * @property null|ChannelContract $channel
 *
 * @method static Builder inChannel(ChannelContract|string|int $channel)
 */
class Cart extends BaseCart implements Adjustable
{
    use HasAdjustmentsViaRelation;
    use RecalculatesAdjustments;

    public function total(): float
    {
        return $this->preAdjustmentTotal() + $this->adjustments()->total();
    }

    /**
     * It equals to itemsTotal(), meaning that it contains the sum of the cart items,
     * including the adjustments of the cart items. Therefore, the adjustments of
     * the cart itself are fully segregated from the adjustments of cart items
     */
    public function preAdjustmentTotal(): float
    {
        return $this->itemsTotal();
    }

    public function itemsTotal(): float
    {
        return $this->items->sum('total');
    }

    public function itemsPreAdjustmentTotal(): float
    {
        return $this->items->sum(fn ($item) => $item->preAdjustmentTotal());
    }

    public function shippingAdjustmentsTotal(): float
    {
        return $this->adjustments()->byType(AdjustmentTypeProxy::SHIPPING())->total();
    }

    public function taxAdjustmentsTotal(): float
    {
        return $this->adjustments()->byType(AdjustmentTypeProxy::TAX())->total();
    }

    public function promotionAdjustmentsTotal(): float
    {
        return $this->adjustments()->byType(AdjustmentTypeProxy::PROMOTION())->total();
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(ChannelProxy::modelClass());
    }

    public function scopeInChannel(Builder $query, ChannelContract|string|int $channel): Builder
    {
        return $query->where('channel_id', $channel instanceof ChannelContract ? $channel->id : $channel);
    }

    /**
     * Prevents restoring/merging the carts of the user across channels. If there is no
     * current channel (the id is null), then only the carts without a channel will match
     */
    public function scopeRestorableForUser($query, $user)
    {
        return parent::scopeRestorableForUser($query, $user)
            ->where('channel_id', app(ChannelContext::class)->id());
    }

    protected static function booted()
    {
        static::creating(function (self $cart) {
            $cart->channel_id ??= app(ChannelContext::class)->id();
        });
    }
}
