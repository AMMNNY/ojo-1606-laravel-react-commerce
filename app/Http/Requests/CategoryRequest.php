<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        $category = $this->route('category');
        $name = Rule::unique('categories');
        if ($category) {
            $name->ignore($category);
        }

        return [
            'name' => [$category ? 'sometimes' : 'required', 'required', 'string', 'max:255', $name],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', File::image()->max('2mb')],
        ];
    }
}
