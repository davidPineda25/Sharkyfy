<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'coupon' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function coupon(): ?string
    {
        return $this->filled('coupon') ? $this->input('coupon') : null;
    }

    /** @return array<int, int> variant id => quantity */
    public function quantities(): array
    {
        return array_map('intval', array_column($this->validated('items'), 'quantity', 'variant_id'));
    }
}
