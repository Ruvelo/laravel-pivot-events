<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Feature;

use Fico7489\Laravel\Pivot\Relations\BelongsToManyCustom;
use Fico7489\Laravel\Pivot\Relations\MorphToManyCustom;
use Fico7489\Laravel\Pivot\Traits\PivotEventTrait as LegacyTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Ruvelo\PivotEvents\Relations\BelongsToMany;
use Ruvelo\PivotEvents\Relations\MorphToMany;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\LegacyUser;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\Role;
use Ruvelo\PivotEvents\Tests\TestCase;
use Ruvelo\PivotEvents\Traits\ExtendFireModelEventTrait;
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

    public function test_extend_fire_model_event_trait_fires_with_the_relation_and_ids(): void
    {
        $model = new class extends Model
        {
            use \Fico7489\Laravel\Pivot\Traits\ExtendFireModelEventTrait;
        };
        $seen = [];
        Event::listen('eloquent.*', function (string $name, array $payload) use (&$seen): void {
            $seen[] = [strstr($name, ':', true), count($payload), $payload[1] ?? null, $payload[2] ?? null];
        });

        $model->fireModelEvent('pivotAttached', false, 'roles', [1, 2], [1 => [], 2 => []]);
        $model->fireModelEvent('saved', false);

        $this->assertSame([['eloquent.pivotAttached', 4, 'roles', [1, 2]], ['eloquent.saved', 1, null, null]], $seen);
    }

    public function test_old_names_are_this_packages_classes(): void
    {
        $this->assertTrue(trait_exists(LegacyTrait::class));
        $this->assertSame(ExtendFireModelEventTrait::class, (new \ReflectionClass('Fico7489\Laravel\Pivot\Traits\ExtendFireModelEventTrait'))->getName());
        $this->assertSame(PivotEventTrait::class, (new \ReflectionClass(LegacyTrait::class))->getName());
        $this->assertSame(BelongsToMany::class, (new \ReflectionClass(BelongsToManyCustom::class))->getName());
        $this->assertSame(MorphToMany::class, (new \ReflectionClass(MorphToManyCustom::class))->getName());
    }
}
