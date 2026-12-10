<?php

namespace App\Http\Requests;

use App\Concerns\SearchAndSharingValidationRules;
use App\Models\Page;
use App\Models\Post;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

/**
 * Validates creating and updating a blog post.
 */
class SavePostRequest extends FormRequest
{
    use SearchAndSharingValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    public function rules(): array
    {
        /** @var Page $blogPage */
        $blogPage = $this->route('page');
        $existingPost = $this->route('post');

        $uniqueSlugInBlog = Rule::unique('posts', 'slug')->where('page_id', $blogPage->id);

        if ($existingPost instanceof Post) {
            $uniqueSlugInBlog->ignore($existingPost->id);
        }

        return [
            ...$this->translatableFieldRules('title', isRequired: true, valueRules: ['max:255']),
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', $uniqueSlugInBlog],
            ...$this->translatableFieldRules('body', isRequired: true),
            // Set by the "Save & publish" button; plain saving keeps the live version unchanged.
            'publish' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            ...$this->searchAndSharingRules(),
        ];
    }
}
