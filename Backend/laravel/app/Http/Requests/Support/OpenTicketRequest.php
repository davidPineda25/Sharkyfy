<?php

namespace App\Http\Requests\Support;

use App\Domain\Support\TicketTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OpenTicketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'topic' => ['required', Rule::enum(TicketTopic::class)],
            'order_number' => ['nullable', 'string', 'max:24'],
            'subject' => ['required', 'string', 'max:140'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ];
    }
}
