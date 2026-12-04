<?php

namespace App\Concerns;

use App\Support\TranslatedInput;

trait TranslatableValidationRules
{
    /**
     * Rules for a field submitted once per language (e.g. title[en], title[de]).
     * When the field is required, only the primary language must be filled in;
     * other languages fall back to it when left empty.
     *
     * @param  list<string>  $valueRules
     * @return array<string, list<string>>
     */
    protected function translatableFieldRules(string $fieldName, bool $isRequired, array $valueRules = []): array
    {
        $rules = [
            $fieldName => [$isRequired ? 'required' : 'nullable', 'array'],
        ];

        foreach (TranslatedInput::supportedLocales() as $locale) {
            $isRequiredForLocale = $isRequired && $locale === TranslatedInput::primaryLocale();

            $rules[$fieldName.'.'.$locale] = [
                $isRequiredForLocale ? 'required' : 'nullable',
                'string',
                ...$valueRules,
            ];
        }

        return $rules;
    }
}
