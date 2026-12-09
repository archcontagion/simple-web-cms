<?php

namespace App\Http\Requests;

use App\Concerns\TranslatableValidationRules;
use App\Enums\VideoPlatform;
use App\Models\Page;
use App\Models\Video;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

/**
 * Validates adding and editing a video. The URL is only entered when adding; the title
 * may stay empty then, because the platform's title is used.
 */
class SaveVideoRequest extends FormRequest
{
    use TranslatableValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    public function rules(): array
    {
        $isAddingVideo = ! $this->route('video') instanceof Video;

        /** @var Page $videoGalleryPage */
        $videoGalleryPage = $this->route('page');

        $rules = [
            ...$this->translatableFieldRules('title', isRequired: ! $isAddingVideo, valueRules: ['max:255']),
            ...$this->translatableFieldRules('description', isRequired: false, valueRules: ['max:20000']),
            'video_group_id' => [
                'nullable',
                'integer',
                // Only groups of this video gallery page.
                Rule::exists('video_groups', 'id')->where('page_id', $videoGalleryPage->id),
            ],
            // Set by the "Save & publish" button; plain saving keeps the live version unchanged.
            'publish' => ['nullable', 'boolean'],
        ];

        if ($isAddingVideo) {
            $rules['url'] = [
                'required',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (VideoPlatform::recognise((string) $value) === null) {
                        $fail(__('Please paste the link of a YouTube or Vimeo video.'));
                    }
                },
            ];
        }

        return $rules;
    }
}
