<?php

namespace App\Http\Requests;

use App\Concerns\PageValidationRules;
use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Stringable;

class UpdatePageRequest extends FormRequest
{
    use PageValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    public function rules(): array
    {
        /** @var Page $page */
        $page = $this->route('page');

        return $this->pageRules($page->id);
    }

    /**
     * Fill in defaults for fields the form may leave out (the page keeps its type), so the
     * rules see complete input.
     */
    protected function prepareForValidation(): void
    {
        /** @var Page $page */
        $page = $this->route('page');

        $this->merge([
            'type' => $this->input('type', $page->type->value),
            'is_root' => $this->boolean('is_root'),
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
        ]);
    }
}
