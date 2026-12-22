<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Ruvelo\PivotEvents\Relations\BelongsToMany;
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

class User extends Model
{
    use PivotEventTrait;

    public $timestamps = false;

    protected $guarded = [];

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        /** @var BelongsToMany<Role, $this> */
        return $this->belongsToMany(Role::class)->withPivot('scope', 'note')->withTimestamps();
    }

    /** @return BelongsToMany<Role, $this> */
    public function adminRoles(): BelongsToMany
    {
        /** @var BelongsToMany<Role, $this> */
        return $this->belongsToMany(Role::class)->wherePivot('scope', 'admin');
    }

    /** @return BelongsToMany<Role, $this> */
    public function rolesUsingPivot(): BelongsToMany
    {
        /** @var BelongsToMany<Role, $this> */
        return $this->belongsToMany(Role::class)->using(RoleUser::class)->withPivot('scope');
    }
}
