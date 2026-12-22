<?php

declare(strict_types=1);

namespace Ruvelo\PivotEvents\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany as Base;
use Ruvelo\PivotEvents\Traits\FiresPivotEventsTrait;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends Base<TRelatedModel, TDeclaringModel>
 */
class MorphToMany extends Base
{
    use FiresPivotEventsTrait;
}
