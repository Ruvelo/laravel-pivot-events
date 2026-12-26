<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Traits;

use Illuminate\Events\QueuedClosure;
use Illuminate\Support\Testing\Fakes\EventFake;

/**
 * Adds pivotAttaching, pivotAttached, pivotDetaching, pivotDetached,
 * pivotUpdating and pivotUpdated to a model's events, fired by its
 * BelongsToMany and MorphToMany relations.
 *
 * Listeners receive the model, the relation's name, the related ids and, for
 * attaching and updating, the pivot attributes by id: ($model, 'roles', [1, 2],
 * [1 => [], 2 => ['expires_at' => ...]]). A listener of an "…ing" event that
 * returns false cancels the write.
 *
 * The model's other events are Laravel's own, untouched.
 */
trait PivotEventTrait
{
    use ExtendRelationsTrait;

    /** @var list<string> */
    private static array $pivotEvents = [
        'pivotAttaching', 'pivotAttached',
        'pivotDetaching', 'pivotDetached',
        'pivotUpdating', 'pivotUpdated',
    ];

    /**
     * @return array<int, string>
     */
    public function getObservableEvents()
    {
        return array_values(array_unique(array_merge(parent::getObservableEvents(), self::$pivotEvents)));
    }

    /**
     * Fire a pivot event, as Laravel fires a model event, with the relation,
     * the ids and the attributes after the model. False when a listener of a
     * halting event returned false.
     *
     * @param  array<int, int|string>  $ids
     * @param  array<int|string, array<string, mixed>>  $attributes
     */
    public function firePivotEvent(string $event, bool $halt, string $relation, array $ids, array $attributes = []): mixed
    {
        if (! isset(static::$dispatcher)) {
            return true;
        }

        $method = $halt ? 'until' : 'dispatch';

        // Event classes from $dispatchesEvents get the model, as for any model event.
        $result = $this->filterModelEventResults($this->fireCustomModelEvent($event, $method));

        if ($result === false) {
            return false;
        }

        return ! empty($result) ? $result : static::$dispatcher->{$method}(
            "eloquent.{$event}: ".static::class, [$this, $relation, $ids, $attributes]
        );
    }

    /**
     * Whether firing any of these events would reach a listener, an observer
     * or a $dispatchesEvents class. Always true under Event::fake(), which
     * records events nobody listens to.
     */
    public function hasPivotListeners(string ...$events): bool
    {
        if (! isset(static::$dispatcher)) {
            return false;
        }

        if (static::$dispatcher instanceof EventFake) {
            return true;
        }

        foreach ($events as $event) {
            if (isset($this->dispatchesEvents[$event]) || static::$dispatcher->hasListeners("eloquent.{$event}: ".static::class)) {
                return true;
            }
        }

        return false;
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotAttaching($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotAttaching', $callback);
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotAttached($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotAttached', $callback);
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotDetaching($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotDetaching', $callback);
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotDetached($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotDetached', $callback);
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotUpdating($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotUpdating', $callback);
    }

    /** @param  QueuedClosure|callable|array<array-key, mixed>|class-string  $callback */
    public static function pivotUpdated($callback, int $priority = 0): void
    {
        static::registerModelEvent('pivotUpdated', $callback);
    }
}
