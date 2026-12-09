<?php

namespace App\Http\Requests;

use App\Concerns\TranslatableValidationRules;
use App\Models\Artwork;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

/**
 * Validates creating and updating an artwork. The image is required only when creating.
 */
class SaveArtworkRequest extends FormRequest
{
    use TranslatableValidationRules;

    /**
     * Largest accepted upload in kilobytes (20 MB).
     */
    public const MAXIMUM_IMAGE_KILOBYTES = 20480;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    public function rules(): array
    {
        /** @var Page $galleryPage */
        $galleryPage = $this->route('page');
        $existingArtwork = $this->route('artwork');
        $isCreating = ! $existingArtwork instanceof Artwork;

        $uniqueSlugInGallery = Rule::unique('artworks', 'slug')->where('page_id', $galleryPage->id);

        if (! $isCreating) {
            $uniqueSlugInGallery->ignore($existingArtwork->id);
        }

        return [
            ...$this->translatableFieldRules('title', isRequired: true, valueRules: ['max:255']),
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', $uniqueSlugInGallery],
            ...$this->translatableFieldRules('description', isRequired: false, valueRules: ['max:20000']),
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')],
            'artwork_medium_id' => ['nullable', 'integer', Rule::exists(ArtworkMedium::class, 'id')],
            'created_on' => ['nullable', 'date'],
            // Set by the "Save & publish" button; plain saving keeps the live version unchanged.
            'publish' => ['nullable', 'boolean'],
            'image' => [
                $isCreating ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.self::MAXIMUM_IMAGE_KILOBYTES,
            ],
        ];
    }
}
