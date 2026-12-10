<?php

namespace Tests;

use Tests\Models\{Post, Tag, User};
use Tests\Factories\{PostFactory, UserFactory};
use PHPUnit\Framework\Attributes\Test;

class RecordsPivotActivityTest extends TestCase
{
    private User $user;

    private Post $post;

    public function setUp(): void
    {
        parent::setUp();

        $this->user = UserFactory::new()->create();
        $this->actingAs($this->user);

        $this->post = PostFactory::new()->create();

        Tag::create(['name' => 'laravel']);
        Tag::create(['name' => 'php']);
        Tag::create(['name' => 'vue']);
    }

    #[Test]
    public function it_records_activity_when_related_models_are_attached()
    {
        $this->post->tags()->attach([1, 2]);

        $this->assertPivotActivity('pivotattached-tags=1,2');
        $this->assertSame([1, 2], $this->post->tags()->pluck('tags.id')->all());
    }

    #[Test]
    public function it_records_activity_when_related_models_are_detached()
    {
        $this->post->tags()->attach([1, 2]);

        $this->post->tags()->detach(1);

        $this->assertPivotActivity('pivotdetached-tags=1');
        $this->assertSame([2], $this->post->tags()->pluck('tags.id')->all());
    }

    #[Test]
    public function it_records_activity_with_all_ids_when_detaching_everything()
    {
        $this->post->tags()->attach([1, 3]);

        $this->post->tags()->detach();

        $this->assertPivotActivity('pivotdetached-tags=1,3');
        $this->assertSame(0, $this->post->tags()->count());
    }

    #[Test]
    public function it_records_activity_when_an_existing_pivot_is_updated()
    {
        $this->post->tags()->attach(2);

        $this->post->tags()->updateExistingPivot(2, ['order' => 5]);

        $this->assertPivotActivity('pivotupdated-tags=2');
        $this->assertSame(5, (int) $this->post->tags()->first()->pivot->order);
    }

    #[Test]
    public function it_records_attach_and_detach_activities_when_syncing()
    {
        $this->post->tags()->attach([1, 2]);

        $this->post->tags()->sync([2, 3]);

        $this->assertPivotActivity('pivotdetached-tags=1');
        $this->assertPivotActivity('pivotattached-tags=3');
        $this->assertSame([2, 3], $this->post->tags()->orderBy('tags.id')->pluck('tags.id')->all());
    }

    private function assertPivotActivity(string $type): void
    {
        $this->assertDatabaseHas('activities', [
            'type' => $type,
            'causer_type' => User::class,
            'causer_id' => $this->user->id,
            'subject_id' => $this->post->id,
            'subject_type' => Post::class,
            'changes' => null
        ]);
    }
}
