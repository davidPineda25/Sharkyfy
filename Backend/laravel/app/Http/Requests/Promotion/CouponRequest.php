<?php

namespace App\Http\Requests\Promotion;

use App\Domain\Promotion\Coupon;
use App\Domain\Promotion\CouponKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Coupon::normalize($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('coupons', 'code')->ignore($this->route('id'))],
            'kind' => ['required', Rule::enum(CouponKind::class)],
            'value' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'min_subtotal_cents' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'once_per_customer' => ['boolean'],
            'ends_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];
    }
}
