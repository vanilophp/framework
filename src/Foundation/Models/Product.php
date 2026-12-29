<?php

declare(strict_types=1);

/**
 * Contains the Product class.
 *
 * @copyright   Copyright (c) 2017 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2017-10-31
 *
 */

namespace Vanilo\Foundation\Models;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Vanilo\Category\Traits\HasTaxons;
use Vanilo\Channel\Traits\Channelable;
use Vanilo\Contracts\Buyable;
use Vanilo\Foundation\Traits\HasAttachmentsFromMediaLibrary;
use Vanilo\Foundation\Traits\LoadsMediaConversionsFromConfig;
use Vanilo\Product\Models\Product as BaseProduct;
use Vanilo\Properties\Traits\HasPropertyValues;
use Vanilo\Shipment\Traits\BelongsToShippingCategory;
use Vanilo\Support\Traits\BuyableModel;
use Vanilo\Support\Traits\HasImagesFromMediaLibrary;
use Vanilo\Taxes\Contracts\Taxable;
use Vanilo\Taxes\Traits\BelongsToTaxCategory;
use Vanilo\Video\Traits\HasVideos;

class Product extends BaseProduct implements Buyable, HasMedia, Taxable
{
    use BelongsToTaxCategory;
    use BelongsToShippingCategory;
    use BuyableModel;
    use Channelable;
    use InteractsWithMedia;
    use HasImagesFromMediaLibrary;
    use HasAttachmentsFromMediaLibrary;
    use LoadsMediaConversionsFromConfig;
    use HasTaxons;
    use HasPropertyValues;
    use HasVideos;

    protected $casts = [
        'price' => 'float',
        'original_price' => 'float',
        'weight' => 'float',
        'height' => 'float',
        'width' => 'float',
        'length' => 'float',
        'stock' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_sale_at' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->registerAttachmentsMediaCollection();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($this->isAttachment($media)) {
            return;
        }

        $this->loadConversionsFromVaniloConfig();
    }
}
