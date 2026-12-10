<?php

namespace Rockbuzz\LaraActivities\Relations;

use Rockbuzz\LaraActivities\Relations\Concerns\FiresPivotEvents;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as EloquentBelongsToMany;

class BelongsToMany extends EloquentBelongsToMany
{
    use FiresPivotEvents;
}
