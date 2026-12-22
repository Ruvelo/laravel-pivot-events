<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Feature;

use Fico7489\Laravel\Pivot\Relations\BelongsToManyCustom;
use Fico7489\Laravel\Pivot\Relations\MorphToManyCustom;
use Fico7489\Laravel\Pivot\Traits\PivotEventTrait as LegacyTrait;
use Ruvelo\PivotEvents\Relations\BelongsToMany;
use Ruvelo\PivotEvents\Relations\MorphToMany;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\LegacyUser;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\Role;
use Ruvelo\PivotEvents\Tests\TestCase;
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

final class LegacyNamesTest extends TestCase
{
    public function test_a_model_written_for_fico7489_laravel_pivot_works_unchanged(): void
    {
        $this->recordPivotEvents();
        $user = LegacyUser::create(['name' => 'Ada']);
        Role::create(['name' => 'Admin', 'slug' => 'admin']);

        LegacyUser::pivotAttached(function ($model, $relationName, $pivotIds, $pivotIdsAttributes): void {
            $model->setAttribute('seen', [$relationName, $pivotIds, $pivotIdsAttributes]);
        });
        $user->roles()->attach(1);

        $this->assertSame(['roles', [1], [1 => []]], $user->getAttribute('seen'));
        $this->assertInstanceOf(BelongsToMany::class, $user->roles());
    }

    public function test_old_names_are_this_packages_classes(): void
    {
        $this->assertTrue(trait_exists(LegacyTrait::class));
        $this->assertSame(PivotEventTrait::class, (new \ReflectionClass(LegacyTrait::class))->getName());
        $this->assertSame(BelongsToMany::class, (new \ReflectionClass(BelongsToManyCustom::class))->getName());
        $this->assertSame(MorphToMany::class, (new \ReflectionClass(MorphToManyCustom::class))->getName());
    }
}
