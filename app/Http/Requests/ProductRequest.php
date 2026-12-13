<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->route('product') ? 'sometimes' : 'required';

        return [
            'name' => [$presence, 'required', 'string', 'max:255'],
            'category_id' => [$presence, 'required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => [$presence, 'required', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/'],
            'stock' => ['sometimes', 'required', 'integer', 'between:0,1000000'],
            'image' => ['nullable', File::image()->max('2mb')],
        ];
    }
}
