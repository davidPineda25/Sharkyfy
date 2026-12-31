<x-mail::message :mail="$message" preheader="{{ $title }}">
# Hello {{ $customer }},

We answered your question **{{ $title }}** ({{ $number }}):

<x-mail::panel>
{!! nl2br(e($answer)) !!}
</x-mail::panel>

<x-mail::button :url="$url">
{{ $hasAccount ? 'Open the conversation' : 'Write to us again' }}
</x-mail::button>

Sharkyfy support
</x-mail::message>
