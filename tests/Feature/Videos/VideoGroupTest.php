<?php

namespace Tests\Feature\Videos;

use App\Enums\PublicationState;
use App\Models\Page;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_shows_ungrouped_videos_first_then_groups_in_order(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create(['slug' => 'videos']);
        $tutorials = VideoGroup::factory()->for($videoGallery)->create(['title' => ['en' => 'Tutorials', 'de' => 'Tutorien'], 'sort_order' => 1]);
        $timelapses = VideoGroup::factory()->for($videoGallery)->create(['title' => ['en' => 'Timelapses'], 'sort_order' => 0]);
        VideoGroup::factory()->for($videoGallery)->create(['title' => ['en' => 'Only drafts'], 'sort_order' => 2]);
        Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Welcome clip']]);
        Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Oil basics'], 'video_group_id' => $tutorials->id]);
        Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Forest timelapse'], 'video_group_id' => $timelapses->id]);
        Video::factory()->draft()->for($videoGallery)->create(['title' => ['en' => 'Unfinished'], 'video_group_id' => VideoGroup::query()->where('sort_order', 2)->value('id')]);

        $this->get('/videos')
            ->assertOk()
            ->assertSeeInOrder(['Welcome clip', 'Timelapses', 'Forest timelapse', 'Tutorials', 'Oil basics'])
            ->assertSee('id="video-group-'.$tutorials->id.'"', false)
            ->assertDontSee('Only drafts');

        $this->get('/de/videos')->assertOk()->assertSee('Tutorien');
    }

    public function test_lightbox_positions_run_across_all_sections(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create(['slug' => 'videos']);
        $group = VideoGroup::factory()->for($videoGallery)->create();
        Video::factory()->for($videoGallery)->create();
        Video::factory()->for($videoGallery)->create(['video_group_id' => $group->id]);

        $this->get('/videos')
            ->assertOk()
            ->assertSeeInOrder(['openVideo(0)', 'openVideo(1)'], false);
    }

    public function test_verified_users_can_create_rename_and_reorder_groups(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pages.video-groups.store', $videoGallery), ['title' => ['en' => 'Tutorials', 'de' => 'Tutorien']])
            ->assertRedirect(route('pages.videos.index', $videoGallery));
        $this->actingAs($user)->post(route('pages.video-groups.store', $videoGallery), ['title' => ['en' => 'Timelapses']]);

        [$tutorials, $timelapses] = $videoGallery->videoGroups()->get()->all();
        $this->assertSame(['de' => 'Tutorien', 'en' => 'Tutorials'], collect($tutorials->getTranslations('title'))->sortKeys()->all());

        $this->actingAs($user)->put(route('pages.video-groups.update', [$videoGallery, $tutorials]), ['title' => ['en' => 'How-tos']]);
        $this->actingAs($user)->patch(route('pages.video-groups.move', [$videoGallery, $timelapses, 'up']));

        $this->assertSame(['Timelapses', 'How-tos'], $videoGallery->videoGroups()->get()->map->title->all());
    }

    public function test_group_description_is_optional_sanitized_and_shown_below_the_heading(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create(['slug' => 'videos']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pages.video-groups.store', $videoGallery), [
                'title' => ['en' => 'Tutorials'],
                'description' => ['en' => '<p onclick="alert(1)">Step by step.</p>', 'de' => '<p>Schritt für Schritt.</p>'],
            ])
            ->assertSessionHasNoErrors();
        $this->actingAs($user)
            ->post(route('pages.video-groups.store', $videoGallery), ['title' => ['en' => 'Timelapses']])
            ->assertSessionHasNoErrors();

        [$tutorials, $timelapses] = $videoGallery->videoGroups()->get()->all();
        $this->assertSame('<p>Step by step.</p>', $tutorials->getTranslation('description', 'en'));
        $this->assertSame([], $timelapses->getTranslations('description'));

        Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Oil basics'], 'video_group_id' => $tutorials->id]);
        Video::factory()->for($videoGallery)->create(['video_group_id' => $timelapses->id]);
        auth()->logout();

        $this->get('/videos')
            ->assertOk()
            ->assertSeeInOrder(['Tutorials', 'Step by step.', 'Oil basics'], false)
            ->assertDontSee('onclick', false);
        $this->get('/de/videos')->assertOk()->assertSee('Schritt für Schritt.');
    }

    public function test_deleting_a_group_keeps_its_videos_ungrouped(): void
    {
        $group = VideoGroup::factory()->create();
        $video = Video::factory()->for($group->page)->create(['video_group_id' => $group->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('pages.video-groups.destroy', [$group->page, $group]))
            ->assertRedirect(route('pages.videos.index', $group->page));

        $this->assertModelMissing($group);
        $this->assertNull($video->refresh()->video_group_id);
    }

    public function test_group_change_of_a_published_video_waits_for_publishing_and_then_goes_to_the_end_of_the_group(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $group = VideoGroup::factory()->for($videoGallery)->create();
        Video::factory()->for($videoGallery)->create(['video_group_id' => $group->id, 'sort_order' => 0]);
        $video = Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Moving clip'], 'sort_order' => 0]);
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('pages.videos.update', [$videoGallery, $video]), [
            'title' => ['en' => 'Moving clip'],
            'video_group_id' => $group->id,
        ]);

        $video->refresh();
        $this->assertNull($video->video_group_id);
        $this->assertSame(PublicationState::Modified, $video->publicationState());

        $this->actingAs($user)->post(route('pages.videos.publish', [$videoGallery, $video]));

        $video->refresh();
        $this->assertSame($group->id, $video->video_group_id);
        $this->assertSame(1, $video->sort_order);
    }

    public function test_a_group_of_another_page_cannot_be_chosen(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $foreignGroup = VideoGroup::factory()->create();
        $video = Video::factory()->for($videoGallery)->create();

        $this->actingAs(User::factory()->create())
            ->put(route('pages.videos.update', [$videoGallery, $video]), [
                'title' => ['en' => 'Clip'],
                'video_group_id' => $foreignGroup->id,
            ])
            ->assertSessionHasErrors(['video_group_id']);
    }

    public function test_moving_a_video_stays_within_its_group(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $group = VideoGroup::factory()->for($videoGallery)->create();
        $ungroupedVideo = Video::factory()->for($videoGallery)->create(['sort_order' => 0]);
        $firstGroupVideo = Video::factory()->for($videoGallery)->create(['video_group_id' => $group->id, 'sort_order' => 0]);
        $secondGroupVideo = Video::factory()->for($videoGallery)->create(['video_group_id' => $group->id, 'sort_order' => 1]);

        $this->actingAs(User::factory()->create())
            ->patch(route('pages.videos.move', [$videoGallery, $secondGroupVideo, 'up']));

        $this->assertSame([$secondGroupVideo->id, $firstGroupVideo->id], $group->videos()->pluck('id')->all());
        $this->assertSame(0, $ungroupedVideo->refresh()->sort_order);
    }

    public function test_admin_list_shows_groups_with_their_videos(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $group = VideoGroup::factory()->for($videoGallery)->create(['title' => ['en' => 'Tutorials']]);
        Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Oil basics'], 'video_group_id' => $group->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('pages.videos.index', $videoGallery))
            ->assertOk()
            ->assertSeeInOrder(['Tutorials', 'Oil basics'])
            ->assertSee(route('pages.videos.create', [$videoGallery, 'group' => $group->id]), false);
    }
}
