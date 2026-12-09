<?php

namespace Tests\Feature;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\User;
use App\Support\NavigationMenu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_update_navigation(): void
    {
        $this->put(route('navigation.update', 'header'), ['navigation' => '[]'])
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_header_and_footer_editors(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Header')
            ->assertSee('Footer')
            ->assertSee('Save &amp; publish', false);
    }

    public function test_update_saves_links_in_order_and_leaves_the_other_menu_alone(): void
    {
        $aboutPage = Page::factory()->create(['title' => ['en' => 'About', 'de' => 'Über']]);
        $footerItem = NavigationItem::factory()->inFooter()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('navigation.update', 'header'), [
                'publish' => 1,
                'menu_location' => 'header',
                'navigation' => json_encode([
                    $this->externalLink('Shop', 'https://shop.example.com'),
                    $this->pageLink($aboutPage, isVisible: false, title: ['en' => 'Who we are', 'de' => '']),
                ]),
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $headerItems = NavigationItem::query()->topLevelIn(NavigationLocation::Header)->get();

        $this->assertCount(2, $headerItems);
        $this->assertSame('https://shop.example.com', $headerItems[0]->url);
        $this->assertSame(['en' => 'Shop'], $headerItems[0]->getTranslations('title'));
        $this->assertSame(NavigationLinkType::Page, $headerItems[1]->link_type);
        $this->assertSame($aboutPage->id, $headerItems[1]->page_id);
        $this->assertFalse($headerItems[1]->is_visible);
        $this->assertSame(['en' => 'Who we are'], $headerItems[1]->getTranslations('title'));

        $this->assertModelExists($footerItem);
    }

    public function test_external_links_need_a_title_and_a_valid_url(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('dashboard'))
            ->put(route('navigation.update', 'footer'), [
                'publish' => 1,
                'menu_location' => 'footer',
                'navigation' => json_encode([
                    $this->externalLink('', 'javascript:alert(1)'),
                ]),
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrorsIn('footer', ['items.0.url', 'items.0.title.en']);

        $this->assertSame(0, NavigationItem::query()->count());
    }

    public function test_subpage_order_and_visibility_are_kept_and_new_subpages_are_added(): void
    {
        $parentPage = Page::factory()->create(['title' => 'Work']);
        $firstSubpage = Page::factory()->childOf($parentPage)->create(['title' => 'A Paintings']);
        $secondSubpage = Page::factory()->childOf($parentPage)->create(['title' => 'B Drawings']);

        $this->actingAs(User::factory()->create())
            ->put(route('navigation.update', 'header'), [
                'publish' => 1,
                'menu_location' => 'header',
                'navigation' => json_encode([
                    $this->pageLink($parentPage, children: [
                        ['page_id' => $secondSubpage->id, 'is_visible' => true],
                        ['page_id' => $firstSubpage->id, 'is_visible' => false],
                    ]),
                ]),
            ])
            ->assertSessionHasNoErrors();

        // Created after the menu was saved: appended and visible.
        $newSubpage = Page::factory()->childOf($parentPage)->create(['title' => 'C Prints']);

        $editorChildren = NavigationMenu::editorItems(NavigationLocation::Header)[0]['children'];

        $this->assertSame([
            ['page_id' => $secondSubpage->id, 'is_visible' => true],
            ['page_id' => $firstSubpage->id, 'is_visible' => false],
            ['page_id' => $newSubpage->id, 'is_visible' => true],
        ], $editorChildren);
    }

    public function test_pages_that_are_not_subpages_are_not_stored_as_children(): void
    {
        $parentPage = Page::factory()->create();
        $unrelatedPage = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put(route('navigation.update', 'header'), [
                'publish' => 1,
                'menu_location' => 'header',
                'navigation' => json_encode([
                    $this->pageLink($parentPage, children: [['page_id' => $unrelatedPage->id, 'is_visible' => true]]),
                ]),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, NavigationItem::query()->whereNotNull('parent_id')->count());
    }

    public function test_public_header_renders_visible_links_in_order_with_subpage_dropdown(): void
    {
        $workPage = Page::factory()->create(['title' => 'Work', 'slug' => 'work']);
        Page::factory()->childOf($workPage)->create(['title' => 'Paintings', 'slug' => 'paintings']);
        $hiddenSubpage = Page::factory()->childOf($workPage)->create(['title' => 'Secret Sketches', 'slug' => 'secret-sketches']);
        Page::factory()->childOf($workPage)->draft()->create(['title' => 'Unfinished Draft', 'slug' => 'unfinished-draft']);
        $draftPage = Page::factory()->draft()->create(['title' => 'Draft Menu Page']);

        $workItem = NavigationItem::factory()->forPage($workPage)->create(['sort_order' => 1]);
        NavigationItem::factory()->forPage($hiddenSubpage)->create([
            'parent_id' => $workItem->id,
            'is_visible' => false,
        ]);
        NavigationItem::factory()->create(['title' => ['en' => 'Shop'], 'url' => 'https://shop.example.com', 'sort_order' => 0]);
        NavigationItem::factory()->hidden()->create(['title' => ['en' => 'Hidden Link'], 'sort_order' => 2]);
        NavigationItem::factory()->forPage($draftPage)->create(['sort_order' => 3]);
        NavigationItem::factory()->inFooter()->create(['title' => ['en' => 'Imprint'], 'url' => '/imprint']);

        $response = $this->get('/work');

        $response->assertOk()
            ->assertSeeInOrder(['Main navigation', 'Shop', 'Work', 'Paintings', 'Footer navigation', 'Imprint'])
            ->assertSee('target="_blank"', false)
            ->assertDontSee('Secret Sketches')
            ->assertDontSee('Unfinished Draft')
            ->assertDontSee('Hidden Link')
            ->assertDontSee('Draft Menu Page');
    }

    public function test_page_link_titles_follow_the_language(): void
    {
        $aboutPage = Page::factory()->create(['title' => ['en' => 'About', 'de' => 'Über uns'], 'slug' => 'about']);
        NavigationItem::factory()->forPage($aboutPage)->create();
        NavigationItem::factory()->create(['title' => ['en' => 'Contact', 'de' => 'Kontakt'], 'url' => '/contact', 'sort_order' => 1]);

        $this->get('/de/about')
            ->assertOk()
            ->assertSee('Über uns')
            ->assertSee('Kontakt')
            ->assertSee('href="'.url('/de/about').'"', false);
    }

    /**
     * @return array<string, mixed>
     */
    public function test_header_has_a_hamburger_menu_below_the_large_breakpoint(): void
    {
        $workPage = Page::factory()->create(['title' => 'Work', 'slug' => 'work']);
        Page::factory()->childOf($workPage)->create(['title' => 'Paintings', 'slug' => 'paintings']);
        $aboutPage = Page::factory()->create(['title' => 'About', 'slug' => 'about']);
        NavigationItem::factory()->forPage($workPage)->create(['sort_order' => 0]);
        NavigationItem::factory()->forPage($aboutPage)->create(['sort_order' => 1]);

        $html = (string) $this->get('/paintings')->assertOk()->getContent();

        // The bar is hidden below lg, the hamburger button and its menu from lg on.
        $this->assertStringContainsString('class="hidden flex-1 lg:block"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*lg:hidden[^"]*"[^>]*aria-controls="mobile-menu"/s', $html);
        $this->assertMatchesRegularExpression('/<div\s+id="mobile-menu"\s+x-show="isMobileMenuOpen"/s', $html);

        // The mobile menu lists the links one per line; the group with the current page starts unfolded.
        $this->assertStringContainsString('aria-label="Subpages of Work"', $html);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertMatchesRegularExpression('/id="mobile-submenu-0"\s+x-show="isExpanded"\s+class=/s', $html);
        $this->assertSame(2, substr_count($html, 'aria-label="Main navigation"'));
    }

    private function externalLink(string $title, string $url): array
    {
        return [
            'title' => ['en' => $title, 'de' => ''],
            'link_type' => 'url',
            'page_id' => null,
            'url' => $url,
            'is_visible' => true,
            'children' => [],
        ];
    }

    /**
     * @param  array<string, string>  $title
     * @param  list<array{page_id: int, is_visible: bool}>  $children
     * @return array<string, mixed>
     */
    private function pageLink(Page $page, bool $isVisible = true, array $title = ['en' => '', 'de' => ''], array $children = []): array
    {
        return [
            'title' => $title,
            'link_type' => 'page',
            'page_id' => $page->id,
            'url' => '',
            'is_visible' => $isVisible,
            'children' => $children,
        ];
    }
}
