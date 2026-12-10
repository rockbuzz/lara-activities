<?php

namespace Tests;

use Tests\Models\{Post, Tag, User, Video};
use Tests\Factories\{PostFactory, UserFactory};
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Rockbuzz\LaraActivities\Models\Activity;

class PivotEventsTest extends TestCase
{
    private Post $post;

    private array $fired = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->actingAs(UserFactory::new()->create());

        $this->post = PostFactory::new()->create();

        Tag::create(['name' => 'laravel']);
        Tag::create(['name' => 'php']);
        Tag::create(['name' => 'vue']);

        foreach (['pivotAttached', 'pivotDetached', 'pivotUpdated'] as $event) {
            Post::$event(function (...$payload) use ($event) {
                $this->fired[] = array_merge([$event], $payload);
            });
        }
    }

    #[Test]
    public function payload_has_model_relation_ids_and_attributes_by_id()
    {
        $this->post->tags()->attach([1 => ['order' => 3], 2], ['order' => 1]);

        [$event, $model, $relation, $ids, $attributes] = $this->fired[0];

        $this->assertSame('pivotAttached', $event);
        $this->assertTrue($model->is($this->post));
        $this->assertSame('tags', $relation);
        $this->assertSame([1, 2], $ids);
        // Mesma precedência do Laravel ao gravar: o atributo geral vence o do id.
        $this->assertSame([1 => ['order' => 1], 2 => ['order' => 1]], $attributes);
        $this->assertSame([1, 1], $this->post->tags()->pluck('order')->map(fn ($o) => (int) $o)->all());
    }

    #[Test]
    public function accepts_models_and_collections_as_ids()
    {
        $this->post->tags()->attach(Tag::find(2));
        $this->post->tags()->attach(Tag::whereIn('id', [1, 3])->get());
        $this->post->tags()->updateExistingPivot(Tag::find(3), ['order' => 7]);

        $this->assertSame([[2], [1, 3], [3]], array_column($this->fired, 3));
        $this->assertTypes(['pivotattached-tags=2', 'pivotattached-tags=1,3', 'pivotupdated-tags=3']);
    }

    #[Test]
    public function detach_without_ids_only_reports_rows_matched_by_the_relation_constraints()
    {
        $this->post->tags()->attach([1 => ['order' => 0], 2 => ['order' => 5], 3 => ['order' => 9]]);

        $this->post->featuredTags()->detach();

        $this->assertSame(['pivotDetached', 'featuredTags', [2, 3]], [
            $this->fired[1][0], $this->fired[1][2], $this->fired[1][3],
        ]);
        $this->assertSame([1], $this->post->tags()->pluck('tags.id')->all());
    }

    #[Test]
    public function morph_to_many_relations_fire_events_and_detach_only_their_own_type()
    {
        // Mesmo id do post: só o tipo do morph separa as linhas da pivot.
        $video = Video::create(['title' => 'video']);
        $this->assertSame($this->post->id, $video->id);
        $video->labels()->attach([1, 2]);

        $this->post->labels()->attach([1, 3]);
        $this->post->labels()->detach();

        $this->assertTypes(['pivotattached-labels=1,3', 'pivotdetached-labels=1,3'], $this->post);
        $this->assertTypes(['pivotattached-labels=1,2'], $video);
        $this->assertSame([1, 2], $video->labels()->pluck('tags.id')->all());
    }

    #[Test]
    public function operations_without_ids_do_not_record_empty_activities()
    {
        $this->post->tags()->detach();
        $this->post->tags()->attach([]);
        $this->post->tags()->sync([]);

        $this->assertSame([], $this->fired);
        $this->assertTypes([]);
    }

    #[Test]
    public function without_events_does_not_fire_or_record_anything()
    {
        Model::withoutEvents(fn () => $this->post->tags()->attach([1, 2]));

        $this->assertSame([], $this->fired);
        $this->assertTypes([]);
        $this->assertSame(2, $this->post->tags()->count());
    }

    #[Test]
    public function observers_receive_pivot_events()
    {
        $observer = new class {
            public array $calls = [];

            public function pivotAttached(Post $post, string $relation, array $ids): void
            {
                $this->calls[] = "attached {$relation} " . implode(',', $ids);
            }

            public function pivotDetached(Post $post, string $relation, array $ids): void
            {
                $this->calls[] = "detached {$relation} " . implode(',', $ids);
            }
        };
        $this->app->instance(get_class($observer), $observer);
        Post::observe($observer);

        $this->post->tags()->toggle([1, 2]);
        $this->post->tags()->toggle([2]);

        $this->assertSame(['attached tags 1,2', 'detached tags 2'], $observer->calls);
    }

    #[Test]
    public function regular_model_events_keep_the_default_payload()
    {
        $payloads = [];
        Post::updated(function (...$payload) use (&$payloads) {
            $payloads[] = $payload;
        });

        $this->post->update(['title' => 'novo']);

        $this->assertCount(1, $payloads[0]);
        $this->assertTypes(['updated-post']);
    }

    private function assertTypes(array $types, ?Model $subject = null): void
    {
        $subject ??= $this->post;

        $this->assertSame($types, Activity::query()
            ->where('subject_type', get_class($subject))
            ->where('subject_id', $subject->id)
            ->where('type', '!=', 'created-' . strtolower(class_basename($subject)))
            ->orderBy('id')
            ->pluck('type')
            ->all());
    }
}
