<?php

declare(strict_types=1);

namespace Vanilo\Channel;

use Closure;
use Illuminate\Support\Facades\Context;
use Vanilo\Channel\Contracts\Channel;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Channel\Models\ChannelProxy;

/**
 * Keeps the id of the current channel in Laravel's Context, therefore
 * it gets added to the log entries and passed on to queued jobs
 */
class DefaultChannelContext implements ChannelContext
{
    protected static ?Closure $resolver = null;

    /** Only the id goes to Laravel's Context, since its content gets serialized into the job payloads */
    protected ?Channel $model = null;

    /**
     * Registers the logic that finds out the current channel (or its id) when it hasn't been set explicitly.
     * It runs on first use, thus it's safe to register it at boot time. Pass null to remove the resolver
     *
     * @param null|callable(): (Channel|int|string|null) $resolver
     */
    public static function resolveUsing(?callable $resolver): void
    {
        static::$resolver = null === $resolver ? null : $resolver(...);
    }

    public function exists(): bool
    {
        return null !== $this->id();
    }

    public function id(): int|string|null
    {
        // A null result isn't retained, because the channel might become known later within the same request
        if (Context::missing(self::CONTEXT_KEY) && null !== $channel = $this->resolve()) {
            $this->set($channel);
        }

        return Context::get(self::CONTEXT_KEY);
    }

    public function channel(): ?Channel
    {
        if (null === $id = $this->id()) {
            return null;
        }

        // The id can change without calling `set()`, e.g. at the end of `within()` or via Laravel's Context
        if ((string) $this->model?->getKey() !== (string) $id) {
            $this->model = ChannelProxy::find($id);
        }

        return $this->model;
    }

    public function set(Channel|int|string|null $channel): void
    {
        $this->model = $channel instanceof Channel ? $channel : null;

        Context::add(self::CONTEXT_KEY, $channel instanceof Channel ? $channel->getKey() : $channel);
    }

    public function forget(): void
    {
        $this->model = null;

        Context::forget(self::CONTEXT_KEY);
    }

    /**
     * Uses `Context::scope()`, thus any other Laravel Context change made by the callback gets reverted as well
     */
    public function within(Channel|int|string $channel, callable $callback): mixed
    {
        return Context::scope(function () use ($channel, $callback) {
            $this->set($channel);

            return $callback();
        });
    }

    protected function resolve(): Channel|int|string|null
    {
        return null === static::$resolver ? null : (static::$resolver)();
    }
}
