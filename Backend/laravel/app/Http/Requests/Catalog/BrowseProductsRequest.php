<?php

namespace App\Http\Requests\Catalog;

use App\Application\Catalog\ProductFilter;
use Illuminate\Foundation\Http\FormRequest;

class BrowseProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'min_cents' => ['nullable', 'integer', 'min:0'],
            'max_cents' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:featured,newest,price_asc,price_desc,rating'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ];
    }

    public function filter(): ProductFilter
    {
        return new ProductFilter(
            search: $this->filled('search') ? trim($this->input('search')) : null,
            category: $this->filled('category') ? $this->input('category') : null,
            minCents: $this->filled('min_cents') ? $this->integer('min_cents') : null,
            maxCents: $this->filled('max_cents') ? $this->integer('max_cents') : null,
            inStock: $this->boolean('in_stock'),
            featured: $this->boolean('featured'),
            sort: $this->input('sort') ?? 'featured',
            page: $this->integer('page', 1),
            perPage: $this->integer('per_page', 12),
        );
    }
}
