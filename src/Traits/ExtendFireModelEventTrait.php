<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Traits;

/**
 * fico7489/laravel-pivot's fireModelEvent(), with the relation, ids and
 * attributes after the event, for models that use this trait directly.
 * PivotEventTrait doesn't need it: it fires pivot events with
 * firePivotEvent() and leaves Laravel's fireModelEvent() alone.
 *
 * Without a relation name it is Laravel's own fireModelEvent().
 */
trait ExtendFireModelEventTrait
{
    /**
     * @param  string  $event
     * @param  bool  $halt
     * @param  string|null  $relationName
     * @param  array<int, int|string>  $ids
     * @param  array<int|string, array<string, mixed>>  $idsAttributes
     * @return mixed
     */
    public function fireModelEvent($event, $halt = true, $relationName = null, $ids = [], $idsAttributes = [])
    {
        if ($relationName === null) {
            return parent::fireModelEvent($event, $halt);
        }

        if (! isset(static::$dispatcher)) {
            return true;
        }

        $method = $halt ? 'until' : 'dispatch';

        $result = $this->filterModelEventResults($this->fireCustomModelEvent($event, $method));

        if ($result === false) {
            return false;
        }

        return ! empty($result) ? $result : static::$dispatcher->{$method}(
            "eloquent.{$event}: ".static::class, [$this, $relationName, $ids, $idsAttributes]
        );
    }
}
