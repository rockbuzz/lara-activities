<?php

namespace Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Rockbuzz\LaraActivities\Traits\RecordsActivity;

class Video extends Model
{
    use RecordsActivity;

    protected $guarded = [];

    public function labels(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
