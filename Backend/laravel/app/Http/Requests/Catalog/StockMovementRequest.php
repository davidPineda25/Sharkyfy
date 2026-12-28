<?php

namespace App\Http\Requests\Catalog;

use App\Domain\Catalog\StockReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:-1000000', 'max:1000000'],
            // Sales and releases are written by orders, never by hand.
            'reason' => ['required', Rule::enum(StockReason::class)->only([
                StockReason::Restock, StockReason::Correction, StockReason::Damage,
            ])],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }
}
