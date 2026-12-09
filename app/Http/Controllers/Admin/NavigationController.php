<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NavigationLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNavigationRequest;
use App\Support\NavigationMenu;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The dashboard: editors for the header and footer navigation. Each menu is saved on
 * its own. Saving stores a draft that visitors do not see; publishing makes it live.
 */
class NavigationController extends Controller
{
    public function edit(): View
    {
        $menus = [];

        foreach (NavigationLocation::cases() as $location) {
            $menus[] = [
                'location' => $location,
                'items' => NavigationMenu::editableItems($location),
                'draftChanges' => NavigationMenu::draftChanges($location),
            ];
        }

        return view('dashboard', [
            'menus' => $menus,
            'editorPages' => NavigationMenu::editorPages(),
            'supportedLocales' => TranslatedInput::supportedLocales(),
            'primaryLocale' => TranslatedInput::primaryLocale(),
        ]);
    }

    public function update(UpdateNavigationRequest $request): RedirectResponse
    {
        $location = $request->navigationLocation();

        /** @var list<array<string, mixed>> $submittedItems */
        $submittedItems = $request->validated('items');
        NavigationMenu::saveDraft($location, $submittedItems);

        if ($request->boolean('publish')) {
            NavigationMenu::publishDraft($location);

            return $this->backToDashboard($location, __(':menu navigation saved and published.', ['menu' => $location->label()]));
        }

        return $this->backToDashboard($location, NavigationMenu::draftChanges($location) === []
            ? __(':menu navigation saved.', ['menu' => $location->label()])
            : __(':menu navigation saved. Visitors see the changes once you publish them.', ['menu' => $location->label()]));
    }

    public function publish(string $location): RedirectResponse
    {
        $navigationLocation = NavigationLocation::from($location);
        NavigationMenu::publishDraft($navigationLocation);

        return $this->backToDashboard($navigationLocation, __(':menu navigation published.', ['menu' => $navigationLocation->label()]));
    }

    public function discardDraft(string $location): RedirectResponse
    {
        $navigationLocation = NavigationLocation::from($location);
        NavigationMenu::discardDraft($navigationLocation);

        return $this->backToDashboard($navigationLocation, __('Unpublished changes of the :menu navigation were discarded.', ['menu' => strtolower($navigationLocation->label())]));
    }

    private function backToDashboard(NavigationLocation $location, string $statusMessage): RedirectResponse
    {
        return redirect()
            ->route('dashboard')
            ->with('navigation_status', $location->value)
            ->with('status', $statusMessage);
    }
}
