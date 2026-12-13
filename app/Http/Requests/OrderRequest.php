<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => [$this->route('order') ? 'sometimes' : 'required', 'required', 'integer', 'exists:users,id'],
            'status' => ['sometimes', 'required', Rule::in(Order::STATUSES)],
        ];
    }
}
