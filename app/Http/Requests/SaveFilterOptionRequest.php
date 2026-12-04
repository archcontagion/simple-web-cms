<?php

namespace App\Http\Requests;

use App\Concerns\TranslatableValidationRules;
use App\Http\Controllers\Admin\FilterOptionController;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

/**
 * Validates gallery filter options (categories and artwork mediums), which share
 * the same fields. The handling controller decides which table is validated against.
 */
class SaveFilterOptionRequest extends FormRequest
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
        /** @var FilterOptionController $filterOptionController */
        $filterOptionController = $this->route()?->getController();
        $filterOptionModelClass = $filterOptionController->filterOptionModelClass();
        $existingFilterOptionId = $this->route('filterOption');

        $uniqueSlug = Rule::unique($filterOptionModelClass, 'slug');

        if ($existingFilterOptionId !== null) {
            $uniqueSlug->ignore((int) $existingFilterOptionId);
        }

        return [
            ...$this->translatableFieldRules('name', isRequired: true, valueRules: ['max:100']),
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', $uniqueSlug],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
