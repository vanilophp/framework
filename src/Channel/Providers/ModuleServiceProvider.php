<?php

declare(strict_types=1);

/**
 * Contains the ModuleServiceProvider class.
 *
 * @copyright   Copyright (c) 2019 Attila Fulop
 * @author      Attila Fulop
 * @license     MIT
 * @since       2019-07-10
 *
 */

namespace Vanilo\Channel\Providers;

use Konekt\Concord\BaseModuleServiceProvider;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Channel\DefaultChannelContext;
use Vanilo\Channel\Models\Channel;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    protected $models = [
        Channel::class
    ];

    public function register()
    {
        parent::register();

        // Using `scopedIf` to respect the binding of the host application, if it was registered earlier
        $this->app->scopedIf(ChannelContext::class, DefaultChannelContext::class);
    }
}
