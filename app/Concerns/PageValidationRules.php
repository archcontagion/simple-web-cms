<?php

namespace App\Concerns;

use App\Enums\PageType;
use App\Models\Page;
use App\Support\LocalizedUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Stringable;

trait PageValidationRules
{
    use SearchAndSharingValidationRules;

    /**
     * Slugs that would collide with application routes at /{slug}.
     *
     * @var list<string>
     */
    private const RESERVED_SLUGS = [
        'admin',
        'dashboard',
        'email',
        'forgot-password',
        'livewire',
        'login',
        'logout',
        'passkeys',
        'register',
        'reset-password',
        'settings',
        'storage',
        'two-factor-challenge',
        'up',
        'user',
    ];

    /**
     * Get the validation rules used to validate pages.
     *
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    protected function pageRules(?int $pageId = null): array
    {
        $selectedPageType = PageType::tryFrom((string) $this->input('type')) ?? PageType::Standard;

        return [
            ...$this->translatableFieldRules('title', isRequired: true, valueRules: ['max:255']),
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                // Language codes are URL prefixes (/de/...), so they cannot be page slugs either.
                Rule::notIn([...self::RESERVED_SLUGS, ...LocalizedUrl::prefixedLocales()]),
                $pageId === null
                    ? Rule::unique(Page::class)
                    : Rule::unique(Page::class)->ignore($pageId),
            ],
            'type' => [
                'required',
                Rule::enum(PageType::class),
                function (string $attribute, mixed $value, Closure $fail) use ($pageId): void {
                    if ($pageId === null) {
                        return;
                    }

                    $page = Page::query()->find($pageId);

                    if ($page !== null && $page->type->value !== $value && $page->hasEntries()) {
                        $fail(__('The page type cannot be changed while the page has artworks or posts.'));
                    }
                },
            ],
            ...$this->translatableFieldRules('body', isRequired: $selectedPageType->requiresBody()),
            // Set by the "Save & publish" button; plain saving keeps the live version unchanged.
            'publish' => ['nullable', 'boolean'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists(Page::class, 'id'),
                function (string $attribute, mixed $value, Closure $fail) use ($pageId): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $parentId = (int) $value;

                    if ($pageId !== null && $parentId === $pageId) {
                        $fail(__('A page cannot be its own parent.'));

                        return;
                    }

                    if ($pageId !== null) {
                        $page = Page::query()->find($pageId);

                        if ($page !== null && in_array($parentId, $page->descendantIds(), true)) {
                            $fail(__('A page cannot be nested under one of its subpages.'));
                        }
                    }

                    if ($this->boolean('is_root')) {
                        $fail(__('The site root page cannot have a parent.'));
                    }
                },
            ],
            'is_root' => [
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($pageId): void {
                    $pageIsPublished = $pageId !== null && (Page::query()->find($pageId)?->isPublished() ?? false);

                    if ($value && ! $pageIsPublished && ! $this->boolean('publish')) {
                        $fail(__('Only published pages can be set as the site root.'));
                    }

                    if ($value && filled($this->input('parent_id'))) {
                        $fail(__('The site root page cannot have a parent.'));
                    }
                },
            ],
            ...$this->searchAndSharingRules(),
        ];
    }
}
