<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Ruvelo\PivotEvents\Relations\MorphToMany;
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

class Post extends Model
{
    use PivotEventTrait;

    public $timestamps = false;

    protected $guarded = [];

    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        /** @var MorphToMany<Tag, $this> */
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
