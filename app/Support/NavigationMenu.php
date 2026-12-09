<?php

namespace App\Support;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\NavigationDraft;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes the header and footer menus.
 *
 * The subpages of a page link always follow the page tree: a subpage created later
 * appears in the menu automatically (visible, at the end). Child navigation items only
 * remember the visibility and position the editor chose for each subpage.
 *
 * Saving a menu in the dashboard stores a draft (NavigationDraft); visitors keep seeing
 * the live navigation items until the draft is published. Logged-in users can preview
 * the draft on the public site with ?navigation-preview=1.
 */
class NavigationMenu
{
    /**
     * Visible links for the public site, in the saved order. Draft pages are left out.
     *
     * @return list<NavigationLink>
     */
    public static function publicLinks(NavigationLocation $location): array
    {
        $currentUrl = rtrim(request()->url(), '/');
        $links = [];
        $navigationItems = self::isPreviewingDrafts() && ($draft = NavigationDraft::forLocation($location)) !== null
            ? self::itemsFromEditorState($location, $draft->items)
            : self::topLevelItems($location);

        foreach ($navigationItems as $navigationItem) {
            if (! $navigationItem->is_visible) {
                continue;
            }

            if (! $navigationItem->isPageLink()) {
                $links[] = new NavigationLink(
                    label: (string) $navigationItem->title,
                    url: (string) $navigationItem->url,
                    opensInNewTab: self::isAbsoluteWebUrl((string) $navigationItem->url),
                    isCurrent: rtrim((string) $navigationItem->url, '/') === $currentUrl,
                );

                continue;
            }

            $page = $navigationItem->page;

            if ($page === null || ! $page->isPublished()) {
                continue;
            }

            $childLinks = [];

            foreach (self::subpageEntries($navigationItem) as $subpageEntry) {
                $subpage = $subpageEntry['page'];

                if (! $subpageEntry['is_visible'] || ! $subpage->isPublished()) {
                    continue;
                }

                $childLinks[] = new NavigationLink(
                    label: $subpage->title,
                    url: $subpage->publicUrl(),
                    isCurrent: rtrim($subpage->publicUrl(), '/') === $currentUrl,
                );
            }

            $links[] = new NavigationLink(
                label: filled($navigationItem->title) ? $navigationItem->title : $page->title,
                url: $page->publicUrl(),
                isCurrent: rtrim($page->publicUrl(), '/') === $currentUrl,
                children: $childLinks,
            );
        }

        return $links;
    }

    /**
     * The menu for the Alpine editor on the dashboard (see resources/js/navigation-editor.js),
     * in the same shape the editor submits and UpdateNavigationRequest validates.
     *
     * @return list<array<string, mixed>>
     */
    public static function editorItems(NavigationLocation $location): array
    {
        return self::editorItemsFromModels(self::topLevelItems($location));
    }

    /**
     * @param  Collection<int, NavigationItem>  $navigationItems
     * @return list<array<string, mixed>>
     */
    private static function editorItemsFromModels(Collection $navigationItems): array
    {
        $editorItems = [];

        foreach ($navigationItems as $navigationItem) {
            $editorItems[] = [
                'title' => self::allLocales($navigationItem->getTranslations('title')),
                'link_type' => $navigationItem->link_type->value,
                'page_id' => $navigationItem->page_id,
                'url' => (string) $navigationItem->url,
                'is_visible' => $navigationItem->is_visible,
                'children' => array_map(
                    fn (array $subpageEntry): array => [
                        'page_id' => $subpageEntry['page']->id,
                        'is_visible' => $subpageEntry['is_visible'],
                    ],
                    self::subpageEntries($navigationItem),
                ),
            ];
        }

        return $editorItems;
    }

    /**
     * All pages for the editor's page picker: id => title, draft flag and direct subpage ids.
     *
     * @return array<int, array{title: string, isDraft: bool, childPageIds: list<int>}>
     */
    public static function editorPages(): array
    {
        $editorPages = [];

        foreach (Page::treeRows() as $treeRow) {
            /** @var Page $page */
            $page = $treeRow['page'];

            $editorPages[$page->id] = [
                'title' => str_repeat('— ', $treeRow['depth']).$page->title,
                'isDraft' => $page->isDraft(),
                'childPageIds' => array_values(array_map(
                    fn (Page $childPage): int => $childPage->id,
                    $page->children->all(),
                )),
            ];
        }

        return $editorPages;
    }

    /**
     * Logged-in users see unpublished menus when the URL asks for it (?navigation-preview=1).
     */
    public static function isPreviewingDrafts(): bool
    {
        return request()->boolean('navigation-preview') && auth()->check();
    }

    /**
     * What the editor starts from: the unpublished draft if there is one, else the live menu.
     *
     * @return list<array<string, mixed>>
     */
    public static function editableItems(NavigationLocation $location): array
    {
        return NavigationDraft::forLocation($location)->items ?? self::editorItems($location);
    }

    /**
     * Store the editor state as the menu's draft. A state equal to the live menu removes
     * the draft, so the menu no longer counts as modified.
     *
     * @param  list<array<string, mixed>>  $submittedItems
     */
    public static function saveDraft(NavigationLocation $location, array $submittedItems): void
    {
        $normalisedItems = self::editorItemsFromModels(self::itemsFromEditorState($location, $submittedItems));

        if ($normalisedItems == self::editorItems($location)) {
            self::discardDraft($location);

            return;
        }

        NavigationDraft::query()->updateOrCreate(['location' => $location], ['items' => $normalisedItems]);
    }

    /**
     * Make the draft the live menu.
     */
    public static function publishDraft(NavigationLocation $location): void
    {
        $draft = NavigationDraft::forLocation($location);

        if ($draft === null) {
            return;
        }

        self::replace($location, $draft->items);
        $draft->delete();
    }

    public static function discardDraft(NavigationLocation $location): void
    {
        NavigationDraft::query()->where('location', $location)->delete();
    }

    /**
     * Human-readable differences between the draft and the live menu, for the dashboard.
     * Links are matched by what they point to (a page or a URL).
     *
     * @return list<string>
     */
    public static function draftChanges(NavigationLocation $location): array
    {
        $draft = NavigationDraft::forLocation($location);

        if ($draft === null) {
            return [];
        }

        $liveItemsByTarget = self::itemsByTarget(self::editorItems($location));
        $draftItemsByTarget = self::itemsByTarget($draft->items);
        $pageTitles = Page::query()->get(['id', 'title'])->mapWithKeys(fn (Page $page): array => [$page->id => $page->title]);
        $changes = [];

        $labelOf = function (array $item) use ($pageTitles): string {
            $primaryTitle = $item['title'][TranslatedInput::primaryLocale()] ?? '';

            return filled($primaryTitle) ? $primaryTitle : (string) ($item['link_type'] === NavigationLinkType::Page->value
                ? ($pageTitles[$item['page_id']] ?? __('Page'))
                : $item['url']);
        };

        foreach ($draftItemsByTarget as $target => $draftItem) {
            $liveItem = $liveItemsByTarget[$target] ?? null;

            if ($liveItem === null) {
                $changes[] = __('Added: :link', ['link' => $labelOf($draftItem)]);
            } elseif (array_diff_key($draftItem, ['position' => true]) != array_diff_key($liveItem, ['position' => true])) {
                $changes[] = __('Changed: :link', ['link' => $labelOf($draftItem)]);
            } elseif ($draftItem['position'] !== $liveItem['position']) {
                $changes[] = __('Moved: :link', ['link' => $labelOf($draftItem)]);
            }
        }

        foreach (array_diff_key($liveItemsByTarget, $draftItemsByTarget) as $removedItem) {
            $changes[] = __('Removed: :link', ['link' => $labelOf($removedItem)]);
        }

        return $changes;
    }

    /**
     * @param  list<array<string, mixed>>  $editorItems
     * @return array<string, array<string, mixed>> "page:12" / "url:https://…" => item with its position
     */
    private static function itemsByTarget(array $editorItems): array
    {
        $itemsByTarget = [];

        foreach ($editorItems as $position => $editorItem) {
            $target = $editorItem['link_type'] === NavigationLinkType::Page->value
                ? 'page:'.$editorItem['page_id']
                : 'url:'.$editorItem['url'];
            $itemsByTarget[$target] = [...$editorItem, 'position' => $position];
        }

        return $itemsByTarget;
    }

    /**
     * Unsaved navigation items built from an editor state, with the same relations the
     * saved ones load, so the public menu and the editor can work with a draft.
     *
     * @param  list<array<string, mixed>>  $editorItems
     * @return Collection<int, NavigationItem>
     */
    private static function itemsFromEditorState(NavigationLocation $location, array $editorItems): Collection
    {
        $linkedPages = Page::query()
            ->with('children')
            ->findMany(array_filter(array_column($editorItems, 'page_id')))
            ->keyBy('id');
        $navigationItems = new Collection;

        foreach ($editorItems as $position => $editorItem) {
            $linkType = NavigationLinkType::from($editorItem['link_type']);

            $navigationItem = new NavigationItem([
                'location' => $location,
                'link_type' => $linkType,
                'page_id' => $linkType === NavigationLinkType::Page ? (int) $editorItem['page_id'] : null,
                'url' => $linkType === NavigationLinkType::Url ? trim((string) $editorItem['url']) : null,
                'is_visible' => (bool) $editorItem['is_visible'],
                'sort_order' => $position,
            ]);
            $navigationItem->replaceTranslations('title', TranslatedInput::clean($editorItem['title'] ?? []));
            $navigationItem->setRelation('page', $linkType === NavigationLinkType::Page ? $linkedPages->get((int) $editorItem['page_id']) : null);
            $navigationItem->setRelation('children', new Collection(array_map(
                fn (array $editorChild): NavigationItem => new NavigationItem([
                    'page_id' => (int) $editorChild['page_id'],
                    'is_visible' => (bool) $editorChild['is_visible'],
                ]),
                $editorItem['children'] ?? [],
            )));

            $navigationItems->push($navigationItem);
        }

        return $navigationItems;
    }

    /**
     * Replace a whole menu with the validated editor state (see UpdateNavigationRequest).
     *
     * @param  list<array<string, mixed>>  $submittedItems
     */
    public static function replace(NavigationLocation $location, array $submittedItems): void
    {
        DB::transaction(function () use ($location, $submittedItems): void {
            // Child items are removed by the foreign key cascade.
            NavigationItem::query()->where('location', $location)->whereNull('parent_id')->delete();

            foreach ($submittedItems as $position => $submittedItem) {
                $linkType = NavigationLinkType::from($submittedItem['link_type']);

                $navigationItem = new NavigationItem([
                    'location' => $location,
                    'link_type' => $linkType,
                    'page_id' => $linkType === NavigationLinkType::Page ? (int) $submittedItem['page_id'] : null,
                    'url' => $linkType === NavigationLinkType::Url ? trim((string) $submittedItem['url']) : null,
                    'is_visible' => (bool) $submittedItem['is_visible'],
                    'sort_order' => $position,
                ]);
                $navigationItem->replaceTranslations('title', TranslatedInput::clean($submittedItem['title'] ?? []));
                $navigationItem->save();

                if ($linkType === NavigationLinkType::Page) {
                    self::saveSubpageEntries($navigationItem, $submittedItem['children'] ?? []);
                }
            }
        });
    }

    /**
     * @param  list<array<string, mixed>>  $submittedChildren
     */
    private static function saveSubpageEntries(NavigationItem $parentItem, array $submittedChildren): void
    {
        // Only real subpages of the linked page are kept; the page tree may have changed meanwhile.
        $childPageIds = Page::query()->where('parent_id', $parentItem->page_id)->pluck('id')->all();
        $position = 0;

        foreach ($submittedChildren as $submittedChild) {
            $childPageId = (int) $submittedChild['page_id'];

            if (! in_array($childPageId, $childPageIds, true)) {
                continue;
            }

            NavigationItem::query()->create([
                'location' => $parentItem->location,
                'parent_id' => $parentItem->id,
                'link_type' => NavigationLinkType::Page,
                'page_id' => $childPageId,
                'is_visible' => (bool) $submittedChild['is_visible'],
                'sort_order' => $position++,
            ]);
        }
    }

    /**
     * @return Collection<int, NavigationItem>
     */
    private static function topLevelItems(NavigationLocation $location): Collection
    {
        return NavigationItem::query()
            ->topLevelIn($location)
            ->with(['page.children', 'children'])
            ->get();
    }

    /**
     * The current subpages of a page link: first those with a saved position, then
     * subpages added since the menu was last saved (visible by default).
     *
     * @return list<array{page: Page, is_visible: bool}>
     */
    private static function subpageEntries(NavigationItem $navigationItem): array
    {
        if (! $navigationItem->isPageLink() || $navigationItem->page === null) {
            return [];
        }

        $remainingSubpagesById = $navigationItem->page->children->keyBy('id');
        $subpageEntries = [];

        foreach ($navigationItem->children as $childItem) {
            $subpage = $remainingSubpagesById->pull($childItem->page_id);

            if ($subpage !== null) {
                $subpageEntries[] = ['page' => $subpage, 'is_visible' => $childItem->is_visible];
            }
        }

        foreach ($remainingSubpagesById as $subpage) {
            $subpageEntries[] = ['page' => $subpage, 'is_visible' => true];
        }

        return $subpageEntries;
    }

    /**
     * @param  array<string, string>  $translations
     * @return array<string, string>
     */
    private static function allLocales(array $translations): array
    {
        $valuesByLocale = [];

        foreach (TranslatedInput::supportedLocales() as $locale) {
            $valuesByLocale[$locale] = $translations[$locale] ?? '';
        }

        return $valuesByLocale;
    }

    private static function isAbsoluteWebUrl(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1
            && parse_url($url, PHP_URL_HOST) !== request()->getHost();
    }
}
