<?php

namespace App\Http\Requests;

use App\Concerns\PageValidationRules;
use App\Enums\PageType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Stringable;

class StorePageRequest extends FormRequest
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
        return $this->pageRules();
    }

    /**
     * Fill in defaults for fields the form may leave out, so the rules see complete input.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', PageType::Standard->value),
            'is_root' => $this->boolean('is_root'),
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
        ]);
    }
}
