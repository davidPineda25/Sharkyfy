<?php

namespace App\Http\Requests\Order;

class PlaceOrderRequest extends CartRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'address_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
