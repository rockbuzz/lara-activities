<?php

namespace Tests;

use Tests\Models\{Post, User};
use PHPUnit\Framework\Attributes\Test;
use Tests\Factories\{ActivityFactory, PostFactory, UserFactory};
use Rockbuzz\LaraActivities\Models\Activity;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityTest extends TestCase
{
    #[Test]
    public function activity_has_casts()
    {
        $activity = new Activity();

        $this->assertEquals([
            'id' => 'int',
            'changes' => 'array'
        ], $activity->getCasts());
    }

    #[Test]
    public function activity_has_subject()
    {
        $post = PostFactory::new()->create();
        $activity = ActivityFactory::new()->create([
            'subject_id' => $post->id,
            'subject_type' => Post::class
        ]);

        $this->assertInstanceOf(MorphTo::class, $activity->subject());
        $this->assertEquals($post->id, $activity->subject->id);
    }

    #[Test]
    public function activity_has_causer()
    {
        $user = UserFactory::new()->create();
        $activity = ActivityFactory::new()->create([
            'causer_id' => $user->id,
            'causer_type' => User::class
        ]);

        $this->assertInstanceOf(MorphTo::class, $activity->causer());
        $this->assertEquals($user->id, $activity->causer->id);
    }
}
