<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['present', 'nullable', 'string', 'max:30'],
            'birthday' => ['present', 'nullable', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
        ];
    }
}
