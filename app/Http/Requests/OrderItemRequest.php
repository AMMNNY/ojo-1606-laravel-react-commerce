<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderItemRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->route('order_item') ? 'sometimes' : 'required';

        return [
            'order_id' => [$presence, 'required', 'integer', 'exists:orders,id'],
            'product_id' => [$presence, 'required', 'integer', 'exists:products,id'],
            'quantity' => [$presence, 'required', 'integer', 'between:1,1000000'],
            'unit_price' => ['sometimes', 'required', 'regex:/\A[0-9]{1,6}(?:\.[0-9]{1,2})?\z/'],
        ];
    }
}
