<?php

namespace App\Http\Requests;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Support\TranslatedInput;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Stringable;

/**
 * Validates one whole menu (header or footer) as sent by the dashboard editor.
 *
 * The editor submits its state as JSON in a single "navigation" field; it is decoded
 * into "items" before validation. Errors go to an error bag named after the menu, so
 * the dashboard shows them next to the right editor.
 */
class UpdateNavigationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->navigationLocation()->value;

        $decodedItems = json_decode((string) $this->input('navigation'), true);

        $this->merge([
            'items' => is_array($decodedItems) ? $decodedItems : null,
        ]);
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|Stringable|string>>
     */
    public function rules(): array
    {
        $titleRules = [];

        foreach (TranslatedInput::supportedLocales() as $locale) {
            $titleRules['items.*.title.'.$locale] = ['nullable', 'string', 'max:100'];
        }

        return [
            // Set by the "Save & publish" button; plain saving stores an unpublished draft.
            'publish' => ['nullable', 'boolean'],
            'items' => ['present', 'array', 'max:50'],
            'items.*' => ['array'],
            'items.*.title' => ['nullable', 'array'],
            ...$titleRules,
            'items.*.link_type' => ['required', Rule::enum(NavigationLinkType::class)],
            'items.*.page_id' => ['nullable', 'required_if:items.*.link_type,page', 'integer', Rule::exists('pages', 'id')],
            // Absolute web URLs, site-relative paths, anchors, e-mail and phone links.
            'items.*.url' => ['nullable', 'required_if:items.*.link_type,url', 'string', 'max:2048', 'regex:/^(https?:\/\/\S+|\/\S*|#\S*|mailto:\S+|tel:\S+)$/i'],
            'items.*.is_visible' => ['required', 'boolean'],
            'items.*.children' => ['nullable', 'array'],
            'items.*.children.*.page_id' => ['required', 'integer'],
            'items.*.children.*.is_visible' => ['required', 'boolean'],
        ];
    }

    /**
     * External links have no page title to fall back on, so they need a title in the primary language.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $primaryLocale = TranslatedInput::primaryLocale();

                foreach ((array) $this->input('items', []) as $position => $item) {
                    $isExternalLink = is_array($item) && ($item['link_type'] ?? null) === NavigationLinkType::Url->value;
                    $primaryTitle = is_array($item) ? ($item['title'][$primaryLocale] ?? '') : '';

                    if ($isExternalLink && trim((string) $primaryTitle) === '') {
                        $validator->errors()->add(
                            'items.'.$position.'.title.'.$primaryLocale,
                            __('Link :number needs a title (:locale).', ['number' => $position + 1, 'locale' => strtoupper($primaryLocale)]),
                        );
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.url.required_if' => __('Link :position needs a URL.'),
            'items.*.url.regex' => __('Link :position: the URL must start with http://, https://, /, #, mailto: or tel:.'),
            'items.*.page_id.required_if' => __('Link :position needs a page.'),
            'items.*.page_id.exists' => __('Link :position points to a page that no longer exists.'),
        ];
    }

    public function navigationLocation(): NavigationLocation
    {
        return NavigationLocation::from((string) $this->route('location'));
    }
}
