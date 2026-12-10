<?php

namespace Tests\Factories;

use Tests\Models\{Post, User};
use Rockbuzz\LaraActivities\Models\Activity;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        return [
            'type' => 'criado-post',
            'causer_id' => UserFactory::new(),
            'causer_type' => User::class,
            'subject_id' => PostFactory::new(),
            'subject_type' => Post::class,
            'changes' => null
        ];
    }
}
