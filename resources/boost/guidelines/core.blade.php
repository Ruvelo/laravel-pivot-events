## ruvelo/laravel-pivot-events

Eloquent events for pivot tables. It replaces `fico7489/laravel-pivot`: same events and listener arguments, and its `Fico7489\Laravel\Pivot\…` class names still resolve. Write new code against `Ruvelo\PivotEvents\…`.

@verbatim
<code-snippet name="Model" lang="php">
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

class User extends Model
{
    use PivotEventTrait;   // on the model that declares the relation

    protected static function booted(): void
    {
        static::pivotAttached(function (User $user, string $relation, array $ids, array $attributes) {
            // $relation: 'roles'; $ids: [1, 2]; $attributes: [1 => [], 2 => ['scope' => 'admin']]
        });

        static::pivotDetaching(function (User $user, string $relation, array $ids) {
            return ! in_array(Role::OWNER, $ids);   // false cancels the write
        });
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('scope');
    }
}
</code-snippet>
@endverbatim

- Events: `pivotAttaching`, `pivotAttached`, `pivotDetaching`, `pivotDetached`, `pivotUpdating`, `pivotUpdated`. Detach listeners get no `$attributes`.
- Fired by `attach()`, `detach()`, `updateExistingPivot()`, `sync()`, `syncWithoutDetaching()`, `syncWithPivotValues()` and `toggle()`, on `belongsToMany()`, `morphToMany()` and `morphedByMany()`. Not by `DB::table('role_user')` writes.
- `attach()` and `detach()` fire once for all ids; `sync()` fires one detach for the removed rows and an attach or update per added or changed row. Nothing to write fires nothing.
- An `…ing` listener returning `false` cancels the write; the method returns `false`, and `sync()`/`toggle()` leave those ids out of their result.
- Observers can have `pivotAttached(User $user, string $relation, array $ids, array $attributes)` and the other event methods.
- `$priority` (second argument of `static::pivotAttached()`) is ignored.

### Moving from fico7489/laravel-pivot

`composer remove fico7489/laravel-pivot && composer require ruvelo/laravel-pivot-events`; existing models keep working. Replace `Fico7489\Laravel\Pivot\` with `Ruvelo\PivotEvents\` in `use` statements.
