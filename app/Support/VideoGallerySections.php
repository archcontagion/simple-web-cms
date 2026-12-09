<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Video;
use App\Models\VideoGroup;
use Illuminate\Support\Collection;

/**
 * Arranges the videos of a video gallery page into its sections: videos without a
 * group first (no heading), then each group in its order. Groups without any of the
 * given videos are left out, so a group with only drafts does not show up publicly.
 */
final class VideoGallerySections
{
    /**
     * @param  Collection<int, Video>  $videos  the videos to show, already in gallery order
     * @return list<array{group: VideoGroup|null, videos: Collection<int, Video>}>
     */
    public static function fromVideos(Page $page, Collection $videos): array
    {
        $videosByGroupId = $videos->groupBy(fn (Video $video): int => $video->video_group_id ?? 0);
        $sections = [];

        if ($videosByGroupId->has(0)) {
            $sections[] = ['group' => null, 'videos' => $videosByGroupId->get(0)->values()];
        }

        foreach ($page->videoGroups()->get() as $videoGroup) {
            if ($videosByGroupId->has($videoGroup->id)) {
                $sections[] = ['group' => $videoGroup, 'videos' => $videosByGroupId->get($videoGroup->id)->values()];
            }
        }

        return $sections;
    }
}
