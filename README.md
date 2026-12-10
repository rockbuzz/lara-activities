# Lara Activities

Lara Activities is a Laravel package that monitors activities for creating, editing, and deleting features, including manipulations of related tables.

<p><img src="https://github.com/rockbuzz/lara-activities/workflows/Main/badge.svg"/></p>


## Requirements

| lara-activities | PHP | Laravel |
|---|---|---|
| 4.x | ^8.1 | 10.x – 13.x |
| 3.x | >=7.3 | 7.x – 12.x |

Since 4.0 the pivot events (`pivotAttached`, `pivotDetached`, `pivotUpdated`) are built in
and `fico7489/laravel-pivot` is no longer a dependency. See [Pivot events](#pivot-events).

## Install

```bash
$ composer require rockbuzz/lara-activities
```
```bash
$ php artisan vendor:publish --provider="Rockbuzz\LaraActivities\ServiceProvider" --tag=migrations
```
```bash
$ php artisan migrate
```
## Usage

```php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Rockbuzz\LaraActivities\Traits\RecordsActivity;

class Post extends Model
{
    use RecordsActivity;

    //optional define activity table
    //public function __construct(array $attributes = [])
    //{
    //    parent::__construct($attributes);
    //
    //    $this->activityTable = 'post_activities';
    //}
}
```

## Pivot events

Models using `RecordsActivity` (or only `Rockbuzz\LaraActivities\Traits\HasPivotEvents`) fire
`pivotAttached`, `pivotDetached` and `pivotUpdated` when a `belongsToMany`/`morphToMany` relation
is changed through `attach`, `detach`, `updateExistingPivot`, `sync`, `syncWithoutDetaching` or `toggle`.

```php
Post::pivotAttached(function (Post $post, string $relation, array $ids, array $attributesById) {
    // ...
});
```

Observers can implement methods with the same names. Notes:

- The events fire after the pivot table is changed; there are no `pivotAttaching`-style events.
- `detach()` without ids reports the ids that were actually attached (respecting `wherePivot` and the morph type).
- Operations that touch no ids (e.g. `detach()` on an empty relation) fire nothing.
- `Model::withoutEvents()` silences them like any model event.

### Upgrading from 3.x

- Remove `fico7489/laravel-pivot` from your app if you required it directly; do not use its
  `PivotEventTrait` together with `RecordsActivity`.
- Regular model events (`created`, `updated`...) now receive only the model, as in plain Laravel.
- `detach()` on an empty relation no longer records a `pivotdetached-<model>` activity.

## Configuration

```bash
$ php artisan vendor:publish --provider="Rockbuzz\LaraActivities\ServiceProvider" --tag=config
```
You can define the layout of the views
```php
'views' => [
    'layout' => 'layouts.admin'
]
```

You can override routes, controllers and middleware
```php
'routes' => [
    'index' => [
        'uri' => 'admin/activities',
        'as' => 'admin.activities',
        'middleware' => ['web', 'auth'],
        'uses' => 'Rockbuzz\LaraActivities\Controllers\ActivitiesController@index'
    ]
]
```

You can define which models will be searched in the activity table
```php
'subjects_class' => [
    'App\Post', 'App\Comment'
],

```

You can also customize the views
```bash
$ php artisan vendor:publish --provider="Rockbuzz\LaraActivities\ServiceProvider" --tag=views
```

You can also customize the lang
```bash
$ php artisan vendor:publish --provider="Rockbuzz\LaraActivities\ServiceProvider" --tag=lang
```

## License

The Lara Activities is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).