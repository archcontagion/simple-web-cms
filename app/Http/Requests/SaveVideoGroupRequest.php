<?php

namespace App\Http\Requests;

use App\Concerns\TranslatableValidationRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Stringable;

class SaveVideoGroupRequest extends FormRequest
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
        return [
            ...$this->translatableFieldRules('title', isRequired: true, valueRules: ['max:255']),
            ...$this->translatableFieldRules('description', isRequired: false, valueRules: ['max:20000']),
        ];
    }
}
