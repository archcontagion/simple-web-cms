<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Enums\VideoPlatform;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveVideoRequest;
use App\Models\Page;
use App\Models\Video;
use App\Models\VideoGroup;
use App\Support\HtmlSanitizer;
use App\Support\TranslatedInput;
use App\Support\VideoMetadataFetcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * Admin CRUD for the videos of one video gallery page (routes: admin/pages/{page}/videos).
 */
class VideoController extends Controller
{
    public function index(Page $page): View
    {
        $this->ensureVideoGalleryPage($page);

        $videos = $page->videos()->with('media')->get();

        // All groups, also empty ones, so videos can be added to them.
        $sections = [['group' => null, 'videos' => $videos->whereNull('video_group_id')->values()]];

        foreach ($page->videoGroups()->get() as $videoGroup) {
            $sections[] = ['group' => $videoGroup, 'videos' => $videos->where('video_group_id', $videoGroup->id)->values()];
        }

        return view('pages.videos.index', [
            'page' => $page,
            'sections' => $sections,
        ]);
    }

    public function create(Page $page): View
    {
        $this->ensureVideoGalleryPage($page);

        return view('pages.videos.create', [
            'page' => $page,
            'groupOptions' => $this->groupOptions($page),
            // "Add video" in a group section preselects that group.
            'preselectedGroupId' => $page->videoGroups()->whereKey(request()->integer('group'))->value('id'),
        ]);
    }

    /**
     * Fetches title and thumbnail from the platform; the video is not created if that fails.
     */
    public function store(SaveVideoRequest $request, Page $page, VideoMetadataFetcher $metadataFetcher): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        /** @var array{platform: VideoPlatform, videoId: string, privateHash: string|null} $recognisedVideo */
        $recognisedVideo = VideoPlatform::recognise($request->string('url')->value());

        try {
            $metadata = $metadataFetcher->fetch($recognisedVideo['platform'], $recognisedVideo['videoId'], $recognisedVideo['privateHash']);
        } catch (RuntimeException $fetchFailure) {
            return back()->withInput()->withErrors(['url' => $fetchFailure->getMessage()]);
        }

        $video = new Video([
            'status' => PageStatus::Draft,
            'platform' => $recognisedVideo['platform'],
            'platform_video_id' => $recognisedVideo['videoId'],
            'platform_private_hash' => $recognisedVideo['privateHash'],
            'url' => trim($request->string('url')->value()),
        ]);
        $video->page()->associate($page);

        $editedValues = $this->editedValues($request->validated());
        $editedValues['title'] += [TranslatedInput::primaryLocale() => $metadata['title']];
        $video->saveEdits($editedValues);

        if ($request->boolean('publish')) {
            $video->publishPendingChanges();
        }

        // New videos go to the end of their group.
        $video->sort_order = $this->nextPositionInGroup($page, $video->video_group_id);
        $video->save();

        // Dimensions let the card reserve its space before the image loads.
        $thumbnailDimensions = getimagesizefromstring($metadata['thumbnailContents']) ?: [0, 0];

        $video->addMediaFromString($metadata['thumbnailContents'])
            ->usingFileName($video->platform->value.'-'.$video->platform_video_id.'.'.$metadata['thumbnailExtension'])
            ->withCustomProperties(['width' => $thumbnailDimensions[0], 'height' => $thumbnailDimensions[1]])
            ->toMediaCollection(Video::THUMBNAIL_COLLECTION);

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', $video->isPublished() ? __('Video added and published.') : __('Video added as draft.'));
    }

    public function edit(Page $page, Video $video): View
    {
        $this->ensureVideoGalleryPage($page);

        return view('pages.videos.edit', [
            'page' => $page,
            'video' => $video->withPendingChangesApplied(),
            'liveVideo' => $video,
            'groupOptions' => $this->groupOptions($page),
        ]);
    }

    public function update(SaveVideoRequest $request, Page $page, Video $video): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $video->saveEdits($this->editedValues($request->validated()));

        if ($request->boolean('publish')) {
            $video->publishPendingChanges();
        }

        $this->moveToEndOfNewGroup($page, $video);
        $video->save();

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', match (true) {
                $request->boolean('publish') => __('Video saved and published.'),
                $video->hasPendingChanges() => __('Changes saved. They go live when you publish them.'),
                default => __('Video saved.'),
            });
    }

    public function destroy(Page $page, Video $video): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        // Deleting the model also removes the stored thumbnail.
        $video->delete();

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', __('Video deleted.'));
    }

    /**
     * Swap the video with its neighbour above or below within its group; the order applies immediately.
     */
    public function move(Page $page, Video $video, string $direction): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        /** @var list<int> $orderedVideoIds */
        $orderedVideoIds = $page->videos()->where('video_group_id', $video->video_group_id)->pluck('id')->all();
        $currentPosition = array_search($video->id, $orderedVideoIds, true);
        $targetPosition = $direction === 'up' ? $currentPosition - 1 : $currentPosition + 1;

        if ($currentPosition !== false && isset($orderedVideoIds[$targetPosition])) {
            [$orderedVideoIds[$currentPosition], $orderedVideoIds[$targetPosition]] = [$orderedVideoIds[$targetPosition], $orderedVideoIds[$currentPosition]];

            DB::transaction(function () use ($orderedVideoIds): void {
                foreach ($orderedVideoIds as $position => $videoId) {
                    Video::query()->whereKey($videoId)->update(['sort_order' => $position]);
                }
            });
        }

        return redirect()->route('pages.videos.index', $page);
    }

    public function publish(Page $page, Video $video): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $video->publishPendingChanges();
        $this->moveToEndOfNewGroup($page, $video);
        $video->save();

        return back()->with('status', __('“:title” is published.', ['title' => $video->title]));
    }

    public function unpublish(Page $page, Video $video): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $video->unpublish();
        $this->moveToEndOfNewGroup($page, $video);
        $video->save();

        return back()->with('status', __('“:title” is offline now (draft).', ['title' => $video->title]));
    }

    public function discardChanges(Page $page, Video $video): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $video->discardPendingChanges();
        $video->save();

        return back()->with('status', __('Unpublished changes of “:title” were discarded.', ['title' => $video->title]));
    }

    /**
     * A video whose (live) group just changed is placed at the end of its new group.
     */
    private function moveToEndOfNewGroup(Page $page, Video $video): void
    {
        if ($video->isDirty('video_group_id')) {
            $video->sort_order = $this->nextPositionInGroup($page, $video->video_group_id);
        }
    }

    private function nextPositionInGroup(Page $page, ?int $videoGroupId): int
    {
        $highestPosition = $page->videos()->where('video_group_id', $videoGroupId)->max('sort_order');

        return $highestPosition === null ? 0 : (int) $highestPosition + 1;
    }

    /**
     * @return array<int, string> group id => title
     */
    private function groupOptions(Page $page): array
    {
        return $page->videoGroups()->get()
            ->mapWithKeys(fn (VideoGroup $videoGroup): array => [$videoGroup->id => $videoGroup->title])
            ->all();
    }

    private function ensureVideoGalleryPage(Page $page): void
    {
        abort_unless($page->type === PageType::VideoGallery, 404);
    }

    /**
     * The form values that go through the publishing workflow (see Video::publishableAttributes()).
     *
     * @param  array<string, mixed>  $validated
     * @return array{title: array<string, string>, description: array<string, string>, video_group_id: int|null}
     */
    private function editedValues(array $validated): array
    {
        return [
            'video_group_id' => filled($validated['video_group_id'] ?? null) ? (int) $validated['video_group_id'] : null,
            'title' => TranslatedInput::clean($validated['title'] ?? []),
            'description' => TranslatedInput::clean(
                $validated['description'] ?? [],
                fn (string $descriptionHtml) => HtmlSanitizer::sanitize($descriptionHtml),
            ),
        ];
    }
}
