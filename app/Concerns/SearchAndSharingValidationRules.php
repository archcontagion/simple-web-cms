<?php

namespace App\Concerns;

use App\Models\LibraryImage;
use Illuminate\Validation\Rule;

/**
 * Validation rules for the "Search & sharing" fields of pages and posts
 * (see App\Models\Concerns\HasSearchAndSharingSettings). All fields are optional;
 * App\Support\SearchAndSharingInput turns the validated input into stored values.
 */
trait SearchAndSharingValidationRules
{
    use TranslatableValidationRules;

    /**
     * @return array<string, list<mixed>>
     */
    protected function searchAndSharingRules(): array
    {
        return [
            ...$this->translatableFieldRules('seo_title', isRequired: false, valueRules: ['max:255']),
            ...$this->translatableFieldRules('meta_description', isRequired: false, valueRules: ['max:500']),
            'share_image_id' => ['nullable', 'integer', Rule::exists(LibraryImage::class, 'id')],
            'noindex' => ['nullable', 'boolean'],
        ];
    }
}
