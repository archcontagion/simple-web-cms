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
 * The dashboard: editors for the header and footer navigation. Each menu is saved
 * on its own, only when its Update button is clicked.
 */
class NavigationController extends Controller
{
    public function edit(): View
    {
        $menus = [];

        foreach (NavigationLocation::cases() as $location) {
            $menus[] = [
                'location' => $location,
                'items' => NavigationMenu::editorItems($location),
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
        NavigationMenu::replace($location, $submittedItems);

        return redirect()
            ->route('dashboard')
            ->with('navigation_status', $location->value)
            ->with('status', __(':menu navigation updated.', ['menu' => $location->label()]));
    }
}
