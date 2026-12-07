<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadProductImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $maxFiles = (int) config('catalog.image_max_files_per_upload', 10);
        $maxKb = (int) config('catalog.image_max_size_kb', 5120);
        $maxWidth = (int) config('catalog.image_max_width', 4096);
        $maxHeight = (int) config('catalog.image_max_height', 4096);

        return [
            'images' => ['required', 'array', 'min:1', "max:{$maxFiles}"],
            'images.*' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                "max:{$maxKb}",
                "dimensions:max_width={$maxWidth},max_height={$maxHeight}",
            ],
        ];
    }
}
