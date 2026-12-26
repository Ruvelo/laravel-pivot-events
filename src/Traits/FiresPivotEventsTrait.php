<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Traits;

use function Illuminate\Support\enum_value;

/**
 * Fires the parent model's pivot events around attach(), detach() and
 * updateExistingPivot(). sync(), toggle(), syncWithoutDetaching() and
 * syncWithPivotValues() go through those, so they fire too.
 *
 * Ids are read the way Laravel reads them for the write itself: a model, an
 * Eloquent or base collection, an array of ids, of models, or of
 * id => attributes, and backed enums. A listener of an "…ing" event that
 * returns false cancels the write, which then returns false; sync() and
 * toggle() leave what was cancelled out of the changes they return.
 *
 * Only for relations on models that use PivotEventTrait.
 */
trait FiresPivotEventsTrait
{
    /** @var array{attached: array<int, int|string>, detached: array<int, int|string>}|null What listeners cancelled during a sync() or toggle() */
    private ?array $cancelledPivotChanges = null;

    /**
     * @param  mixed  $ids
     * @param  array<string, mixed>  $attributes
     * @param  bool  $touch
     * @return false|void
     */
    public function attach($ids, array $attributes = [], $touch = true)
    {
        $records = $this->pivotEventRecords($ids, $attributes);

        if ($records === []) {
            parent::attach($ids, $attributes, $touch);

            return;
        }

        $keys = array_keys($records);

        if ($this->firePivotEvent('pivotAttaching', true, $keys, $records) === false) {
            $this->rememberCancelledPivotChange('attached', $keys);

            return false;
        }

        parent::attach($ids, $attributes, $touch);

        $this->firePivotEvent('pivotAttached', false, $keys, $records);
    }

    /**
     * @param  mixed  $ids
     * @param  bool  $touch
     * @return int|false
     */
    public function detach($ids = null, $touch = true)
    {
        // Reading every id costs a query: skipped when nobody would hear the events.
        if ($ids === null && ! $this->pivotEventsAreHeard('pivotDetaching', 'pivotDetached')) {
            return parent::detach($ids, $touch);
        }

        // Every row this relation would delete: its wherePivot() constraints apply.
        $keys = $ids === null
            ? $this->castKeys($this->newPivotQuery()->pluck($this->relatedPivotKey)->all())
            : array_keys($this->pivotEventRecords($ids));

        if ($keys === []) {
            return parent::detach($ids, $touch);
        }

        if ($this->firePivotEvent('pivotDetaching', true, $keys) === false) {
            $this->rememberCancelledPivotChange('detached', $keys);

            return false;
        }

        $result = parent::detach($ids, $touch);

        $this->firePivotEvent('pivotDetached', false, $keys);

        return $result;
    }

    /**
     * @param  mixed  $id
     * @param  array<string, mixed>  $attributes
     * @param  bool  $touch
     * @return int|false
     */
    public function updateExistingPivot($id, array $attributes, $touch = true)
    {
        $key = $this->castKey(enum_value($this->parseId($id)));
        $records = [$key => $attributes];

        if ($this->firePivotEvent('pivotUpdating', true, [$key], $records) === false) {
            return false;
        }

        $result = parent::updateExistingPivot($id, $attributes, $touch);

        $this->firePivotEvent('pivotUpdated', false, [$key], $records);

        return $result;
    }

    /**
     * @param  mixed  $ids
     * @param  bool  $detaching
     * @return array{attached: array<int, mixed>, detached: array<int, mixed>, updated: array<int, mixed>}
     */
    public function sync($ids, $detaching = true)
    {
        $outer = $this->trackCancelledPivotChanges();

        try {
            $changes = parent::sync($ids, $detaching);
            $changes['attached'] = $this->withoutCancelled('attached', $changes['attached']);
            $changes['detached'] = $this->withoutCancelled('detached', $changes['detached']);

            return $changes;
        } finally {
            $this->cancelledPivotChanges = $outer;
        }
    }

    /**
     * @param  mixed  $ids
     * @param  bool  $touch
     * @return array{attached: array<int, mixed>, detached: array<int, mixed>}
     */
    public function toggle($ids, $touch = true)
    {
        $outer = $this->trackCancelledPivotChanges();

        try {
            $changes = parent::toggle($ids, $touch);
            $changes['attached'] = $this->withoutCancelled('attached', $changes['attached']);
            $changes['detached'] = $this->withoutCancelled('detached', $changes['detached']);

            return $changes;
        } finally {
            $this->cancelledPivotChanges = $outer;
        }
    }

    /**
     * The ids and pivot attributes a write will store, as Laravel builds them:
     * attributes given for one id are merged under those given for the call.
     *
     * @param  mixed  $ids
     * @param  array<string, mixed>  $attributes
     * @return array<int|string, array<string, mixed>>
     */
    protected function pivotEventRecords($ids, array $attributes = []): array
    {
        $records = [];

        foreach ($this->parseIds($ids) as $key => $value) {
            [$id, $values] = $this->extractAttachIdAndAttributes($key, $value, $attributes);
            $records[$this->castKey(enum_value($id))] = $values;
        }

        return $records;
    }

    /**
     * @param  array<int, int|string>  $keys
     * @param  array<int|string, array<string, mixed>>  $records
     */
    protected function firePivotEvent(string $event, bool $halt, array $keys, array $records = []): mixed
    {
        if (! method_exists($this->parent, 'firePivotEvent')) {
            return true;
        }

        return $this->parent->firePivotEvent($event, $halt, (string) $this->getRelationName(), $keys, $records);
    }

    protected function pivotEventsAreHeard(string ...$events): bool
    {
        return method_exists($this->parent, 'hasPivotListeners') && $this->parent->hasPivotListeners(...$events);
    }

    /**
     * Starts recording what listeners cancel; returns what an outer sync() was recording.
     *
     * @return array{attached: array<int, int|string>, detached: array<int, int|string>}|null
     */
    private function trackCancelledPivotChanges(): ?array
    {
        $outer = $this->cancelledPivotChanges;
        $this->cancelledPivotChanges = ['attached' => [], 'detached' => []];

        return $outer;
    }

    /**
     * The changes Laravel reported, less the ids a listener cancelled. Keys are
     * kept as Laravel returned them.
     *
     * @param  'attached'|'detached'  $type
     * @param  array<int, mixed>  $changes
     * @return array<int, mixed>
     */
    private function withoutCancelled(string $type, array $changes): array
    {
        $cancelled = $this->cancelledPivotChanges[$type] ?? [];

        return $cancelled === [] ? $changes : array_filter(
            $changes,
            fn (mixed $key): bool => ! in_array($key, $cancelled, false),
        );
    }

    /**
     * @param  'attached'|'detached'  $type
     * @param  array<int, int|string>  $keys
     */
    private function rememberCancelledPivotChange(string $type, array $keys): void
    {
        if ($this->cancelledPivotChanges !== null) {
            $this->cancelledPivotChanges[$type] = [...$this->cancelledPivotChanges[$type], ...array_values($keys)];
        }
    }
}
