<?php

namespace Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Rockbuzz\LaraActivities\Traits\RecordsActivity;

class Post extends Model
{
    use RecordsActivity;

    protected $fillable = [
        'title',
        'content',
        'published_at',
        'public',
        'metadata->plans'
    ];

    public $casts = [
        'metadata' => 'array',
        'published_at' => 'datetime'
    ];

    public function setPublicAttribute($value): void
    {
        $metadata = is_array($this->metadata) ? $this->metadata : [];
        $this->attributes['metadata'] = json_encode(array_merge($metadata ?? [], ['public' => $value]));
    }

    public function getPublicAttribute(): bool
    {
        return (bool)$this->metadata['public'];
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withPivot('order');
    }

    public function featuredTags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->wherePivot('order', '>', 0);
    }

    public function labels(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
