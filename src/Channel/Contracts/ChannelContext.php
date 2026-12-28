<?php

declare(strict_types=1);

namespace Vanilo\Channel\Contracts;

/**
 * Tells which channel (if any) the application is currently operating in.
 *
 * The context itself is always available, but the channel in it is optional:
 * simple shops, admin areas or console commands typically have no channel.
 */
interface ChannelContext
{
    /** The key of the channel id in Laravel's Context */
    public const string CONTEXT_KEY = 'vanilo.channel_id';

    /**
     * Returns whether there is a channel in the current context
     */
    public function exists(): bool;

    /**
     * Returns the id of the current channel, without loading the model, or null if there is no channel
     */
    public function id(): int|string|null;

    /**
     * Returns the current channel, or null if there is no channel
     */
    public function channel(): ?Channel;

    /**
     * Sets the current channel. Passing null explicitly states that there is no channel
     */
    public function set(Channel|int|string|null $channel): void;

    /**
     * Discards the channel that has been set, as if it was never specified
     */
    public function forget(): void;

    /**
     * Runs the callback in the context of the given channel, then restores the original context
     */
    public function within(Channel|int|string $channel, callable $callback): mixed;
}
