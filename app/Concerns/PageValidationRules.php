<?php

namespace App\Concerns;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait PageValidationRules
{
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
        'two-factor-challenge',
        'up',
        'user',
    ];

    /**
     * Get the validation rules used to validate pages.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function pageRules(?int $pageId = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::notIn(self::RESERVED_SLUGS),
                $pageId === null
                    ? Rule::unique(Page::class)
                    : Rule::unique(Page::class)->ignore($pageId),
            ],
            'body' => ['required', 'string'],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists(Page::class, 'id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($pageId): void {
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
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value && $this->input('status') !== PageStatus::Published->value) {
                        $fail(__('Only published pages can be set as the site root.'));
                    }

                    if ($value && filled($this->input('parent_id'))) {
                        $fail(__('The site root page cannot have a parent.'));
                    }
                },
            ],
        ];
    }
}
