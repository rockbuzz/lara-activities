<?php

namespace Rockbuzz\LaraActivities\Relations;

use Rockbuzz\LaraActivities\Relations\Concerns\FiresPivotEvents;
use Illuminate\Database\Eloquent\Relations\MorphToMany as EloquentMorphToMany;

class MorphToMany extends EloquentMorphToMany
{
    use FiresPivotEvents;
}
