<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\Post;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\Role;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\Tag;
use Ruvelo\PivotEvents\Tests\Fixtures\Models\User;
use Ruvelo\PivotEvents\Tests\Fixtures\Observers\UserObserver;
use Ruvelo\PivotEvents\Tests\TestCase;

final class PivotEventsTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create(['name' => 'Ada']);
        foreach (['admin', 'editor', 'viewer'] as $slug) {
            Role::create(['name' => ucfirst($slug), 'slug' => $slug]);
        }
        $this->recordPivotEvents();
    }

    public function test_attach_fires_one_attaching_and_one_attached_with_the_payload(): void
    {
        $this->user->roles()->attach([1 => ['scope' => 'own'], 2 => ['scope' => 'team']], ['note' => 'imported']);

        $this->assertSame(['pivotAttaching', 'pivotAttached'], $this->firedNames());
        $this->assertSame($this->user, $this->fired[1]['model']);
        $this->assertSame('roles', $this->fired[1]['relation']);
        $this->assertSame([1, 2], $this->fired[1]['ids']);
        $this->assertSame([1 => ['scope' => 'own', 'note' => 'imported'], 2 => ['scope' => 'team', 'note' => 'imported']], $this->fired[1]['attributes']);
        $this->assertSame(2, $this->user->roles()->count());
    }

    public function test_attributes_given_for_the_call_win_as_laravel_stores_them(): void
    {
        $this->user->roles()->attach([1 => ['scope' => 'own']], ['scope' => 'call']);

        $this->assertSame([1 => ['scope' => 'call']], $this->fired[1]['attributes']);
        $this->assertSame('call', $this->user->roles()->first()?->pivot?->getAttribute('scope'));
    }

    /** @return iterable<string, array{0: callable(): mixed, 1: list<int>}> */
    public static function idForms(): iterable
    {
        yield 'an int' => [fn () => 1, [1]];
        yield 'a numeric string' => [fn () => '1', [1]];
        yield 'a model' => [fn () => Role::find(1), [1]];
        yield 'an Eloquent collection' => [fn () => Role::whereIn('id', [1, 2])->get(), [1, 2]];
        yield 'a base collection' => [fn () => collect([1, 2]), [1, 2]];
        yield 'an array of models (fico7489/laravel-pivot#96)' => [fn () => [Role::find(1), Role::find(3)], [1, 3]];
        yield 'a base collection of models (#100)' => [fn () => collect([Role::find(2), Role::find(3)]), [2, 3]];
    }

    /**
     * @param  callable(): mixed  $ids
     * @param  list<int>  $expected
     */
    #[DataProvider('idForms')]
    public function test_ids_are_read_in_every_form_laravel_accepts(callable $ids, array $expected): void
    {
        $this->user->roles()->attach($ids());
        $this->assertSame($expected, $this->fired[1]['ids']);

        $this->recordPivotEvents();
        $this->user->roles()->detach($ids());
        $this->assertSame(['pivotDetaching', 'pivotDetached'], $this->firedNames());
        $this->assertSame($expected, $this->fired[1]['ids']);
        $this->assertSame(0, $this->user->roles()->count());
    }

    public function test_detach_with_no_ids_reports_every_row_it_deletes(): void
    {
        $this->user->roles()->attach([1, 2, 3]);
        $this->recordPivotEvents();

        $this->assertSame(3, $this->user->roles()->detach());
        $this->assertSame([1, 2, 3], $this->fired[1]['ids']);
        $this->assertSame([], $this->fired[1]['attributes']);
    }

    public function test_detach_with_no_ids_respects_where_pivot(): void
    {
        $this->user->roles()->attach([1 => ['scope' => 'admin'], 2 => ['scope' => 'team']]);
        $this->recordPivotEvents();

        $this->user->adminRoles()->detach();

        $this->assertSame([1], $this->fired[1]['ids']);
        $this->assertSame([2], $this->user->roles()->pluck('roles.id')->all());
    }

    public function test_detach_with_no_ids_reports_rows_whose_role_a_scope_hides(): void
    {
        $this->user->roles()->attach([1, 2]);
        Role::addGlobalScope('hidden', fn ($query) => $query->where('slug', '!=', 'admin'));
        $this->recordPivotEvents();

        try {
            $this->assertSame(2, $this->user->roles()->detach());
            $this->assertSame([1, 2], $this->fired[1]['ids']);
        } finally {
            Role::clearBootedModels();
        }
    }

    public function test_detach_with_no_ids_and_no_listeners_reads_nothing_first(): void
    {
        $this->user->roles()->attach([1, 2]);
        Event::forget('eloquent.pivot*');
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertSame(2, $this->user->roles()->detach());

        $queries = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();
        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('delete', strtolower($queries[0]));
    }

    public function test_detach_with_no_ids_still_reads_the_ids_for_a_listener_of_one_model(): void
    {
        $this->user->roles()->attach([1, 2]);
        Event::forget('eloquent.pivot*');
        $seen = null;
        User::pivotDetached(function ($model, $relation, $ids) use (&$seen): void {
            $seen = $ids;
        });

        $this->user->roles()->detach();

        $this->assertSame([1, 2], $seen);
    }

    public function test_detach_with_no_ids_fires_under_event_fake(): void
    {
        $this->user->roles()->attach([1, 2]);
        Event::forget('eloquent.pivot*');
        Event::fake();

        $this->user->roles()->detach();

        Event::assertDispatched('eloquent.pivotDetached: '.User::class, fn (string $name, array $payload): bool => $payload[2] === [1, 2]);
    }

    public function test_nothing_to_write_fires_nothing(): void
    {
        $this->user->roles()->attach([]);
        $this->user->roles()->detach([]);
        $this->user->roles()->detach();

        $this->assertSame([], $this->fired);
    }

    public function test_update_existing_pivot(): void
    {
        $this->user->roles()->attach(1);
        $this->recordPivotEvents();

        $this->assertSame(1, $this->user->roles()->updateExistingPivot(Role::find(1), ['scope' => 'admin']));

        $this->assertSame(['pivotUpdating', 'pivotUpdated'], $this->firedNames());
        $this->assertSame([1], $this->fired[1]['ids']);
        $this->assertSame([1 => ['scope' => 'admin']], $this->fired[1]['attributes']);
    }

    public function test_sync_fires_per_attached_and_updated_row_and_once_for_detached(): void
    {
        $this->user->roles()->attach(1, ['scope' => 'old']);
        $this->user->roles()->attach(2);
        $this->recordPivotEvents();

        $changes = $this->user->roles()->sync([1 => ['scope' => 'new'], 3]);

        $this->assertSame([3], array_values($changes['attached']));
        $this->assertSame([2], array_values($changes['detached']));
        $this->assertSame([1], array_values($changes['updated']));
        $this->assertSame(
            ['pivotDetaching', 'pivotDetached', 'pivotUpdating', 'pivotUpdated', 'pivotAttaching', 'pivotAttached'],
            $this->firedNames(),
        );
        $this->assertSame([2], $this->fired[1]['ids']);
        $this->assertSame([1 => ['scope' => 'new']], $this->fired[3]['attributes']);
        $this->assertSame([3], $this->fired[5]['ids']);
    }

    public function test_sync_without_changes_fires_nothing(): void
    {
        $this->user->roles()->attach([1, 2]);
        $this->recordPivotEvents();

        $this->user->roles()->sync([1, 2]);
        $this->user->roles()->syncWithoutDetaching([1]);

        $this->assertSame([], $this->fired);
    }

    public function test_toggle_and_sync_with_pivot_values(): void
    {
        $this->user->roles()->attach(1);
        $this->recordPivotEvents();

        $this->assertSame(['attached' => [2], 'detached' => [1]], $this->user->roles()->toggle([1, 2]));
        $this->assertSame(['pivotDetaching', 'pivotDetached', 'pivotAttaching', 'pivotAttached'], $this->firedNames());

        $this->recordPivotEvents();
        $this->user->roles()->syncWithPivotValues([2, 3], ['scope' => 'team']);
        $this->assertSame(['pivotUpdating', 'pivotUpdated', 'pivotAttaching', 'pivotAttached'], $this->firedNames());
        $this->assertSame([3], $this->fired[3]['ids']);
        $this->assertSame([3 => ['scope' => 'team']], $this->fired[3]['attributes']);
    }

    public function test_returning_false_from_attaching_cancels_the_attach(): void
    {
        User::pivotAttaching(fn () => false);

        $this->assertFalse($this->user->roles()->attach(1));
        $this->assertSame(0, $this->user->roles()->count());
        $this->assertNotContains('pivotAttached', $this->firedNames());
    }

    public function test_returning_false_from_detaching_and_updating_cancels(): void
    {
        $this->user->roles()->attach(1, ['scope' => 'team']);
        User::pivotDetaching(fn () => false);
        User::pivotUpdating(fn () => false);

        $this->assertFalse($this->user->roles()->detach(1));
        $this->assertFalse($this->user->roles()->updateExistingPivot(1, ['scope' => 'admin']));
        $this->assertSame('team', $this->user->roles()->first()?->pivot?->getAttribute('scope'));
    }

    public function test_sync_leaves_cancelled_rows_out_of_its_changes(): void
    {
        $this->user->roles()->attach([1, 2]);
        User::pivotAttaching(fn ($user, $relation, array $ids) => in_array(3, $ids, true) ? false : null);
        User::pivotDetaching(fn () => false);

        $changes = $this->user->roles()->sync([2, 3]);

        $this->assertSame([[], [], []], [array_values($changes['attached']), array_values($changes['detached']), array_values($changes['updated'])]);
        $this->assertSame([1, 2], $this->user->roles()->orderBy('roles.id')->pluck('roles.id')->all());

        $toggled = $this->user->roles()->toggle([1, 3]);
        $this->assertSame([[], []], [array_values($toggled['attached']), array_values($toggled['detached'])]);
    }

    public function test_observers_receive_the_payload_and_can_cancel(): void
    {
        UserObserver::$calls = [];
        User::observe(UserObserver::class);
        Role::create(['id' => 99, 'name' => 'Locked', 'slug' => 'locked']);

        $this->user->roles()->attach([1, 99]);
        $this->assertFalse($this->user->roles()->detach([99]));

        $this->assertSame([['pivotAttached', 'roles', [1, 99]], ['pivotDetaching', 'roles', [99]]], UserObserver::$calls);
        $this->assertSame(2, $this->user->roles()->count());
    }

    public function test_morph_to_many_and_morphed_by_many(): void
    {
        $post = Post::create(['title' => 'Hello']);
        $tag = Tag::create(['name' => 'news']);

        $post->tags()->attach($tag);
        $this->assertSame(['pivotAttaching', 'pivotAttached'], $this->firedNames());
        $this->assertSame('tags', $this->fired[1]['relation']);

        $this->recordPivotEvents();
        $tag->posts()->detach($post);
        $this->assertSame($tag, $this->fired[1]['model']);
        $this->assertSame('posts', $this->fired[1]['relation']);
        $this->assertSame([$post->id], $this->fired[1]['ids']);
    }

    public function test_custom_pivot_classes(): void
    {
        $this->user->rolesUsingPivot()->attach([1, 2], ['scope' => 'team']);
        $this->user->rolesUsingPivot()->updateExistingPivot(1, ['scope' => 'admin']);
        $this->user->rolesUsingPivot()->detach(2);

        $this->assertSame(
            ['pivotAttaching', 'pivotAttached', 'pivotUpdating', 'pivotUpdated', 'pivotDetaching', 'pivotDetached'],
            $this->firedNames(),
        );
        $this->assertSame('rolesUsingPivot', $this->fired[1]['relation']);
    }

    public function test_without_events_fires_nothing(): void
    {
        Model::withoutEvents(fn () => $this->user->roles()->attach(1));

        $this->assertSame([], $this->fired);
        $this->assertSame(1, $this->user->roles()->count());
    }

    public function test_other_model_events_keep_laravels_payload(): void
    {
        $payloads = [];
        Event::listen('eloquent.saved: '.User::class, function (...$args) use (&$payloads): void {
            $payloads[] = $args;
        });

        $this->user->update(['name' => 'Grace']);

        $this->assertCount(1, $payloads);
        $this->assertSame([$this->user], $payloads[0]);
    }

    public function test_backed_enum_ids(): void
    {
        $this->user->roles()->attach([RoleId::Editor]);

        $this->assertSame([2], $this->fired[1]['ids']);
        $this->assertTrue(DB::table('role_user')->where('role_id', 2)->exists());
    }
}

enum RoleId: int
{
    case Editor = 2;
}
