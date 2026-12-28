<?php

declare(strict_types=1);

namespace Vanilo\Channel\Tests\Dummies;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Vanilo\Channel\Contracts\ChannelContext;

class RecordChannelJob implements ShouldQueue
{
    use Queueable;

    public static array $recordedIds = [];

    public function handle(ChannelContext $context): void
    {
        self::$recordedIds[] = $context->id();
    }
}
