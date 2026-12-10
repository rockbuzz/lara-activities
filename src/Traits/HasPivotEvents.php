<?php

namespace Rockbuzz\LaraActivities\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Rockbuzz\LaraActivities\Relations\MorphToMany;
use Rockbuzz\LaraActivities\Relations\BelongsToMany;

/**
 * Eventos de model para relações many-to-many (o Laravel não tem eventos nativos para isso).
 *
 *     Post::pivotAttached(function (Post $post, string $relation, array $ids, array $attributes) {
 *         // ...
 *     });
 *
 * Também funcionam em observers (métodos pivotAttached, pivotDetached e pivotUpdated).
 * As relações são trocadas pelos pontos de extensão do próprio Eloquent
 * (newBelongsToMany/newMorphToMany); nenhum método interno é sobrescrito.
 */
trait HasPivotEvents
{
    public static function pivotAttached($callback): void
    {
        static::registerModelEvent('pivotAttached', $callback);
    }

    public static function pivotDetached($callback): void
    {
        static::registerModelEvent('pivotDetached', $callback);
    }

    public static function pivotUpdated($callback): void
    {
        static::registerModelEvent('pivotUpdated', $callback);
    }

    public function initializeHasPivotEvents(): void
    {
        $this->addObservableEvents(['pivotAttached', 'pivotDetached', 'pivotUpdated']);
    }

    protected function newBelongsToMany(
        Builder $query,
        Model $parent,
        $table,
        $foreignPivotKey,
        $relatedPivotKey,
        $parentKey,
        $relatedKey,
        $relationName = null
    ) {
        return new BelongsToMany(...func_get_args());
    }

    protected function newMorphToMany(
        Builder $query,
        Model $parent,
        $name,
        $table,
        $foreignPivotKey,
        $relatedPivotKey,
        $parentKey,
        $relatedKey,
        $relationName = null,
        $inverse = false
    ) {
        return new MorphToMany(...func_get_args());
    }
}
