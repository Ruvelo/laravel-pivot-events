<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Ruvelo\PivotEvents\Traits\ExtendFireModelEventTrait;

/** A model that uses fico7489/laravel-pivot's ExtendFireModelEventTrait on its own. */
class Team extends Model
{
    use ExtendFireModelEventTrait;

    public $timestamps = false;

    protected $guarded = [];
}
