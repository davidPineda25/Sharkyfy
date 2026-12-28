<?php

namespace App\Http\Requests\Catalog;

use App\Domain\Catalog\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'details' => ['array', 'max:12'],
            'details.*.label' => ['required', 'string', 'max:40'],
            'details.*.value' => ['required', 'string', 'max:160'],
            'is_featured' => ['boolean'],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'variants' => ['required', 'array', 'min:1', 'max:60'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.sku' => ['required', 'string', 'max:60'],
            'variants.*.color_name' => ['nullable', 'string', 'max:40'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'variants.*.size' => ['nullable', 'string', 'max:40'],
            'variants.*.price_cents' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'variants.*.compare_at_cents' => ['nullable', 'integer', 'min:1', 'max:100000000000'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'variants.*.sku' => 'SKU',
            'variants.*.price_cents' => 'price',
            'variants.*.compare_at_cents' => 'price before the discount',
            'variants.*.stock' => 'stock',
            'details.*.label' => 'detail name',
            'details.*.value' => 'detail',
        ];
    }
}
