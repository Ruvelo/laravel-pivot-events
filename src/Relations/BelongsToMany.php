<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as Base;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Ruvelo\PivotEvents\Traits\FiresPivotEventsTrait;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends Base<TRelatedModel, TDeclaringModel, Pivot>
 */
class BelongsToMany extends Base
{
    use FiresPivotEventsTrait;
}
