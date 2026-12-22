<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Observers;

use Ruvelo\PivotEvents\Tests\Fixtures\Models\User;

class UserObserver
{
    /** @var list<array{string, string, array<int, mixed>}> */
    public static array $calls = [];

    /** @param  array<int, mixed>  $ids */
    public function pivotAttached(User $user, string $relation, array $ids, array $attributes): void
    {
        self::$calls[] = ['pivotAttached', $relation, $ids];
    }

    /** @param  array<int, mixed>  $ids */
    public function pivotDetaching(User $user, string $relation, array $ids): ?bool
    {
        self::$calls[] = ['pivotDetaching', $relation, $ids];

        return in_array(99, $ids, true) ? false : null;
    }
}
