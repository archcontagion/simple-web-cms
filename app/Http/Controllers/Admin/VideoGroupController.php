<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveVideoGroupRequest;
use App\Models\Page;
use App\Models\VideoGroup;
use App\Support\HtmlSanitizer;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Groups (titled sections) of a video gallery page (routes: admin/pages/{page}/video-groups).
 * Groups are structure, like the order of videos, so changes apply immediately.
 */
class VideoGroupController extends Controller
{
    public function create(Page $page): View
    {
        $this->ensureVideoGalleryPage($page);

        return view('pages.video-groups.create', ['page' => $page]);
    }

    public function store(SaveVideoGroupRequest $request, Page $page): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $highestPosition = $page->videoGroups()->max('sort_order');

        $videoGroup = new VideoGroup(['sort_order' => $highestPosition === null ? 0 : (int) $highestPosition + 1]);
        $videoGroup->page()->associate($page);
        $this->fillTexts($videoGroup, $request->validated());
        $videoGroup->save();

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', __('Group “:title” added.', ['title' => $videoGroup->title]));
    }

    public function edit(Page $page, VideoGroup $videoGroup): View
    {
        $this->ensureVideoGalleryPage($page);

        return view('pages.video-groups.edit', ['page' => $page, 'videoGroup' => $videoGroup]);
    }

    public function update(SaveVideoGroupRequest $request, Page $page, VideoGroup $videoGroup): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $this->fillTexts($videoGroup, $request->validated());
        $videoGroup->save();

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', __('Group “:title” saved.', ['title' => $videoGroup->title]));
    }

    /**
     * The group's videos are kept; the foreign key makes them ungrouped.
     */
    public function destroy(Page $page, VideoGroup $videoGroup): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        $videoGroup->delete();

        return redirect()
            ->route('pages.videos.index', $page)
            ->with('status', __('Group “:title” deleted. Its videos are now ungrouped.', ['title' => $videoGroup->title]));
    }

    /**
     * Swap the group with its neighbour above or below.
     */
    public function move(Page $page, VideoGroup $videoGroup, string $direction): RedirectResponse
    {
        $this->ensureVideoGalleryPage($page);

        /** @var list<int> $orderedGroupIds */
        $orderedGroupIds = $page->videoGroups()->pluck('id')->all();
        $currentPosition = array_search($videoGroup->id, $orderedGroupIds, true);
        $targetPosition = $direction === 'up' ? $currentPosition - 1 : $currentPosition + 1;

        if ($currentPosition !== false && isset($orderedGroupIds[$targetPosition])) {
            [$orderedGroupIds[$currentPosition], $orderedGroupIds[$targetPosition]] = [$orderedGroupIds[$targetPosition], $orderedGroupIds[$currentPosition]];

            DB::transaction(function () use ($orderedGroupIds): void {
                foreach ($orderedGroupIds as $position => $groupId) {
                    VideoGroup::query()->whereKey($groupId)->update(['sort_order' => $position]);
                }
            });
        }

        return redirect()->route('pages.videos.index', $page);
    }

    /**
     * Title and optional description per language; the description is sanitized rich text.
     *
     * @param  array<string, mixed>  $validated
     */
    private function fillTexts(VideoGroup $videoGroup, array $validated): void
    {
        $videoGroup->replaceTranslations('title', TranslatedInput::clean($validated['title']));
        $videoGroup->replaceTranslations('description', TranslatedInput::clean(
            $validated['description'] ?? [],
            fn (string $descriptionHtml) => HtmlSanitizer::sanitize($descriptionHtml),
        ));
    }

    private function ensureVideoGalleryPage(Page $page): void
    {
        abort_unless($page->type === PageType::VideoGallery, 404);
    }
}
