<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Ruvelo\PivotEvents\Relations\MorphToMany;
use Ruvelo\PivotEvents\Traits\PivotEventTrait;

class Tag extends Model
{
    use PivotEventTrait;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * The inverse side: morphedByMany() fires too.
     *
     * @return MorphToMany<Post, $this>
     */
    public function posts(): MorphToMany
    {
        /** @var MorphToMany<Post, $this> */
        return $this->morphedByMany(Post::class, 'taggable');
    }
}
