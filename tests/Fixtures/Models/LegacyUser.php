<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Models;

use Fico7489\Laravel\Pivot\Traits\PivotEventTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Written as for fico7489/laravel-pivot, on purpose. */
class LegacyUser extends Model
{
    use PivotEventTrait;

    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id');
    }
}
