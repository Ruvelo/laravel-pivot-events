<p align="center">
  <a href="#moving-from-fico7489laravel-pivot"><strong>Moving from fico7489/laravel-pivot</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#events"><strong>Events</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-pivot-events/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-pivot-events/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Pivot Events

Eloquent events for pivot tables: `attach()`, `detach()`, `sync()`, `toggle()` and `updateExistingPivot()` fire `pivotAttached`, `pivotDetached` and `pivotUpdated`, with the API of `fico7489/laravel-pivot`. That package stops at Laravel 12: on Laravel 13, Composer quietly installs its 2018 release instead. This one is for Laravel 12 and 13, and it reports what Laravel actually writes: ids given as collections, arrays of models or enums, rows deleted by `detach()`, and changes a listener cancelled.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require ruvelo/laravel-pivot-events
```

```php
use Illuminate\Database\Eloquent\Model;
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

class User extends Model
{
    use PivotEventTrait;

    protected static function booted(): void
    {
        static::pivotAttached(function (User $user, string $relation, array $ids, array $attributes) {
            // $user->roles()->attach([1, 2]) → 'roles', [1, 2], [1 => [], 2 => []]
        });
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }
}
```

There's nothing to publish or configure.

Coming from fico7489/laravel-pivot? Swap the package; your models work as they are. See [Moving from fico7489/laravel-pivot](#moving-from-fico7489laravel-pivot).

## Events

| Event | Fired by | Listener gets |
|---|---|---|
| `pivotAttaching`, `pivotAttached` | `attach()`, and `sync()` and `toggle()` for each row they add | `$model, $relation, $ids, $attributes` |
| `pivotDetaching`, `pivotDetached` | `detach()`, and `sync()` and `toggle()` for the rows they remove | `$model, $relation, $ids` |
| `pivotUpdating`, `pivotUpdated` | `updateExistingPivot()`, and `sync()` for each row whose pivot values change | `$model, $relation, $ids, $attributes` |

`$relation` is the relation method's name, `'roles'`. `$ids` lists the related ids, and `$attributes` holds the pivot values written for each: `[1 => [], 2 => ['expires_at' => '2027-01-01']]`.

Ids can be given in any form Laravel takes: an id, an array of ids or of `id => attributes`, a model, a collection, an array of models, a backed enum.

`attach()` and `detach()` fire once for all their ids. `sync()` fires as Laravel writes: one `pivotDetaching`/`pivotDetached` for the rows it removes, then a `pivotUpdating`/`pivotUpdated` or a `pivotAttaching`/`pivotAttached` per row it changes or adds. Nothing to write, nothing fired. `detach()` with no ids reads the ids it deletes only when something listens to `pivotDetaching` or `pivotDetached` (a listener, an observer, `$dispatchesEvents`, or `Event::fake()`); otherwise it runs just the delete.

`belongsToMany()`, `morphToMany()` and `morphedByMany()` fire them, with custom pivot models (`using()`) too. The trait goes on the model that declares the relation: `$user->roles()->attach()` fires on the user.

### Listening

In the model:

```php
protected static function booted(): void
{
    static::pivotDetached(function (User $user, string $relation, array $ids) {
        if ($relation === 'roles') {
            Cache::forget("user:{$user->id}:permissions");
        }
    });
}
```

In an observer, with a method per event:

```php
class UserObserver
{
    public function pivotAttached(User $user, string $relation, array $ids, array $attributes): void
    {
        //
    }
}
```

Or as any model event, by name: `Event::listen('eloquent.pivotAttached: '.User::class, ...)`.

### Cancelling

A listener of `pivotAttaching`, `pivotDetaching` or `pivotUpdating` that returns `false` stops the write, as `saving` does. The method returns `false`, and `sync()` and `toggle()` leave the ids out of what they return:

```php
static::pivotDetaching(function (User $user, string $relation, array $ids) {
    return ! in_array(Role::OWNER, $ids);   // the owner role can't be taken away
});

// The user has roles 1 (the owner) and 3. Both stay:
$user->roles()->sync([2]);   // ['attached' => [2], 'detached' => [], 'updated' => []]
```

`User::withoutEvents()` and a model with no event dispatcher fire nothing, as for Laravel's own events.

## Moving from fico7489/laravel-pivot

```
composer remove fico7489/laravel-pivot
composer require ruvelo/laravel-pivot-events
```

That's all. `Fico7489\Laravel\Pivot\Traits\PivotEventTrait`, `ExtendRelationsTrait`, `FiresPivotEventsTrait`, `ExtendFireModelEventTrait`, `Relations\BelongsToManyCustom` and `Relations\MorphToManyCustom` answer as this package's classes, so models and listeners keep working. Nothing loads until an old name is used.

To have the code say what it runs, replace `Fico7489\Laravel\Pivot\` with `Ruvelo\PivotEvents\` in your `use` statements.

### What changed, on purpose

Events, their names and their arguments are the same, apart from these fixes:

| | fico7489/laravel-pivot | Now |
|---|---|---|
| Laravel 13 | Doesn't install: Composer falls back to 3.0.3, from 2018 | Supported |
| Ids as a base collection, an array of models, enums | Left out of the events, or threw | Reported |
| `attach([1, 2 => ['note' => 'a']], ['note' => 'b'])` | Reported `1 => ['note' => 'b'], 2 => ['note' => 'a']` | Reports what Laravel writes: `'b'` for both |
| `detach()` with no ids | Read ids through the related model, so rows its global scopes hide (soft-deleted ones, say) were neither reported nor deleted | Every row is deleted and reported, as Laravel does; `wherePivot()` applies |
| A listener cancelling a write inside `sync()` or `toggle()` | The row was kept, but still listed as attached or detached | Left out of what they return |
| `attach([])`, `detach([])`, `detach()` on nothing | Fired events with no ids | Fire nothing |
| The model's other events (`saving`, `updated`, …) | Listeners got three extra arguments, `null, [], []`, after the model | Laravel's own, untouched |
| `$priority` (`static::pivotAttached($callback, $priority)`) | Ignored | Still accepted, still ignored: model events have no priority |
| Laravel | 5.5 to 12 | 12 and 13 |

## Laravel Boost

The package ships guidelines for [Laravel Boost](https://github.com/laravel/boost), so AI coding assistants in your project write code against this API. Run `php artisan boost:install` after installing.

## Requirements

- PHP 8.3+
- Laravel 12 or 13

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `composer check` before sending a pull request.

## Credits

- [François Bultez](https://github.com/francoisbultez)
- The API is [fico7489/laravel-pivot](https://github.com/fico7489/laravel-pivot)'s, by Filip Horvat, MIT licensed.

## License

MIT, as the original. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
