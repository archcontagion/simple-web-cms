<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveFilterOptionRequest;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Shared admin CRUD for gallery filter options. Categories and artwork mediums have
 * identical fields (translated name, slug, sort order), so each concrete controller
 * only names its model, route prefix and headings.
 */
abstract class FilterOptionController extends Controller
{
    /**
     * @return class-string<Category|ArtworkMedium>
     */
    abstract public function filterOptionModelClass(): string;

    /**
     * Route name prefix, e.g. "categories" for categories.index.
     */
    abstract protected function routeNamePrefix(): string;

    abstract protected function pluralHeading(): string;

    abstract protected function singularHeading(): string;

    public function index(): View
    {
        $filterOptions = $this->filterOptionModelClass()::query()
            ->withCount('artworks')
            ->ordered()
            ->get();

        return view('pages.filter-options.index', [
            ...$this->viewLabels(),
            'filterOptions' => $filterOptions,
        ]);
    }

    public function create(): View
    {
        return view('pages.filter-options.create', $this->viewLabels());
    }

    public function store(SaveFilterOptionRequest $request): RedirectResponse
    {
        $filterOption = new ($this->filterOptionModelClass());
        $this->fillFilterOption($filterOption, $request->validated());
        $filterOption->save();

        return redirect()
            ->route($this->routeNamePrefix().'.index')
            ->with('status', __(':item created.', ['item' => $this->singularHeading()]));
    }

    public function edit(string $filterOption): View
    {
        return view('pages.filter-options.edit', [
            ...$this->viewLabels(),
            'filterOption' => $this->findFilterOption($filterOption),
        ]);
    }

    public function update(SaveFilterOptionRequest $request, string $filterOption): RedirectResponse
    {
        $existingFilterOption = $this->findFilterOption($filterOption);
        $this->fillFilterOption($existingFilterOption, $request->validated());
        $existingFilterOption->save();

        return redirect()
            ->route($this->routeNamePrefix().'.index')
            ->with('status', __(':item updated.', ['item' => $this->singularHeading()]));
    }

    public function destroy(string $filterOption): RedirectResponse
    {
        // Artworks keep existing; their category/medium is set to null by the foreign key.
        $this->findFilterOption($filterOption)->delete();

        return redirect()
            ->route($this->routeNamePrefix().'.index')
            ->with('status', __(':item deleted.', ['item' => $this->singularHeading()]));
    }

    private function findFilterOption(string $filterOptionId): Category|ArtworkMedium
    {
        return $this->filterOptionModelClass()::query()->findOrFail((int) $filterOptionId);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fillFilterOption(Category|ArtworkMedium $filterOption, array $validated): void
    {
        $filterOption->slug = $validated['slug'];
        $filterOption->sort_order = (int) ($validated['sort_order'] ?? 0);
        $filterOption->replaceTranslations('name', TranslatedInput::clean($validated['name']));
    }

    /**
     * @return array{routeNamePrefix: string, pluralHeading: string, singularHeading: string}
     */
    private function viewLabels(): array
    {
        return [
            'routeNamePrefix' => $this->routeNamePrefix(),
            'pluralHeading' => $this->pluralHeading(),
            'singularHeading' => $this->singularHeading(),
        ];
    }
}
