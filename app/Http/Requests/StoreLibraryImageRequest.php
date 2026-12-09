<?php

namespace App\Http\Requests;

use App\Models\LibraryImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLibraryImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.LibraryImage::MAXIMUM_UPLOAD_KILOBYTES],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
