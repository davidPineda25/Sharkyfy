<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Search and paging shared by every list in the panel. */
class ListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:20'],
            'role' => ['nullable', 'string', 'max:20'],
            'visible' => ['nullable', 'boolean'],
            'low' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function text(string $key): ?string
    {
        return $this->filled($key) ? trim($this->input($key)) : null;
    }

    public function pageNumber(): int
    {
        return $this->integer('page', 1);
    }
}
