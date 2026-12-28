<?php

namespace App\Http\Requests\Order;

use App\Domain\Payment\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            // Only the sandbox gateway reads this.
            'simulate' => ['nullable', 'in:approve,decline'],
        ];
    }
}
