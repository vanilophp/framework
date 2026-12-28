<?php

declare(strict_types=1);

namespace Vanilo\Channel\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Vanilo\Channel\Contracts\ChannelContext;
use Vanilo\Channel\DefaultChannelContext;
use Vanilo\Channel\Tests\Dummies\RecordChannelJob;
use Vanilo\Channel\Tests\Factories\ChannelFactory;

class ChannelContextTest extends TestCase
{
    protected function tearDown(): void
    {
        DefaultChannelContext::resolveUsing(null);
        RecordChannelJob::$recordedIds = [];

        parent::tearDown();
    }

    #[Test] public function there_is_no_channel_by_default()
    {
        $this->assertInstanceOf(DefaultChannelContext::class, $this->context());
        $this->assertFalse($this->context()->exists());
        $this->assertNull($this->context()->id());
        $this->assertNull($this->context()->channel());
    }

    #[Test] public function a_channel_model_can_be_set()
    {
        $channel = ChannelFactory::new()->create();

        $this->context()->set($channel);

        $this->assertTrue($this->context()->exists());
        $this->assertSame($channel->id, $this->context()->id());
        $this->assertSame($channel, $this->context()->channel());
    }

    #[Test] public function a_channel_id_can_be_set_and_the_model_is_only_loaded_when_requested()
    {
        $channel = ChannelFactory::new()->create();
        DB::enableQueryLog();

        $this->context()->set($channel->id);

        $this->assertTrue($this->context()->exists());
        $this->assertSame($channel->id, $this->context()->id());
        $this->assertCount(0, DB::getQueryLog());

        $this->assertTrue($channel->is($this->context()->channel()));
        $this->context()->channel();
        $this->assertCount(1, DB::getQueryLog());
    }

    #[Test] public function the_channel_is_null_if_the_id_belongs_to_no_channel()
    {
        $this->context()->set(999);

        $this->assertSame(999, $this->context()->id());
        $this->assertNull($this->context()->channel());
    }

    #[Test] public function the_channel_can_be_resolved_with_a_callback()
    {
        $channel = ChannelFactory::new()->create();
        $calls = 0;
        DefaultChannelContext::resolveUsing(function () use ($channel, &$calls) {
            $calls++;

            return $channel;
        });

        $this->assertSame(0, $calls);
        $this->assertTrue($this->context()->exists());
        $this->assertSame($channel->id, $this->context()->id());
        $this->assertSame($channel, $this->context()->channel());
        $this->assertSame(1, $calls);
    }

    #[Test] public function the_callback_can_return_a_channel_id()
    {
        $channel = ChannelFactory::new()->create();
        DefaultChannelContext::resolveUsing(fn () => $channel->id);

        $this->assertSame($channel->id, $this->context()->id());
        $this->assertTrue($channel->is($this->context()->channel()));
    }

    #[Test] public function a_null_result_of_the_callback_is_not_retained()
    {
        $id = null;
        DefaultChannelContext::resolveUsing(function () use (&$id) {
            return $id;
        });

        $this->assertFalse($this->context()->exists());

        $id = 7;
        $this->assertSame(7, $this->context()->id());
    }

    #[Test] public function an_explicitly_set_channel_takes_precedence_over_the_callback()
    {
        DefaultChannelContext::resolveUsing(fn () => 1);

        $this->context()->set(2);

        $this->assertSame(2, $this->context()->id());
    }

    #[Test] public function explicitly_setting_null_takes_precedence_over_the_callback()
    {
        DefaultChannelContext::resolveUsing(fn () => 1);

        $this->context()->set(null);

        $this->assertFalse($this->context()->exists());
        $this->assertNull($this->context()->id());
        $this->assertNull($this->context()->channel());
    }

    #[Test] public function forgetting_the_channel_falls_back_to_the_callback()
    {
        $this->context()->set(2);
        $this->context()->forget();
        $this->assertFalse($this->context()->exists());

        DefaultChannelContext::resolveUsing(fn () => 1);
        $this->context()->set(2);
        $this->context()->forget();
        $this->assertSame(1, $this->context()->id());
    }

    #[Test] public function within_uses_the_given_channel_and_restores_the_original_one()
    {
        [$original, $other] = ChannelFactory::new()->count(2)->create()->all();
        $this->context()->set($original);

        $result = $this->context()->within($other, function () use ($other) {
            $this->assertSame($other->id, $this->context()->id());
            $this->assertSame($other, $this->context()->channel());

            return 'result';
        });

        $this->assertSame('result', $result);
        $this->assertSame($original->id, $this->context()->id());
        $this->assertTrue($original->is($this->context()->channel()));
    }

    #[Test] public function within_restores_the_missing_channel_even_if_the_callback_fails()
    {
        try {
            $this->context()->within(3, fn () => throw new RuntimeException('Oops'));
            $this->fail('The exception should have been propagated');
        } catch (RuntimeException $e) {
            $this->assertSame('Oops', $e->getMessage());
        }

        $this->assertFalse($this->context()->exists());
    }

    #[Test] public function only_the_channel_id_is_stored_in_the_laravel_context()
    {
        $channel = ChannelFactory::new()->create();

        $this->context()->set($channel);

        $this->assertSame([ChannelContext::CONTEXT_KEY => $channel->id], Context::all());
    }

    #[Test] public function the_model_follows_the_changes_of_the_laravel_context()
    {
        [$first, $second] = ChannelFactory::new()->count(2)->create()->all();
        $this->context()->set($first);

        Context::add(ChannelContext::CONTEXT_KEY, $second->id);

        $this->assertSame($second->id, $this->context()->id());
        $this->assertTrue($second->is($this->context()->channel()));
    }

    #[Test] public function the_channel_does_not_leak_into_the_next_request()
    {
        $this->context()->set(5);

        $this->startNewLifecycle();

        $this->assertFalse($this->context()->exists());
    }

    #[Test] public function queued_jobs_inherit_the_channel_they_were_dispatched_from()
    {
        $this->useDatabaseQueue();

        $this->context()->set(5);
        dispatch(new RecordChannelJob());
        $this->context()->forget();
        dispatch(new RecordChannelJob());
        $this->startNewLifecycle();

        $this->artisan('queue:work', ['--once' => true]);
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertSame([5, null], RecordChannelJob::$recordedIds);
    }

    #[Test] public function the_implementation_can_be_replaced()
    {
        $custom = new class () extends DefaultChannelContext {
            public function id(): int|string|null
            {
                return 42;
            }
        };
        $this->app->scoped(ChannelContext::class, fn () => $custom);

        $this->assertSame(42, $this->context()->id());
        $this->assertTrue($this->context()->exists());
    }

    private function context(): ChannelContext
    {
        return $this->app->make(ChannelContext::class);
    }

    /** Does the same cleanup as Laravel's queue worker between two jobs */
    private function startNewLifecycle(): void
    {
        $this->app->forgetScopedInstances();
        Facade::clearResolvedInstances();
    }

    private function useDatabaseQueue(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.connection' => null]);

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }
}
