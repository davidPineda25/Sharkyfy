<x-mail::layout>
{{ $slot }}

<x-slot:footer>
Sharkyfy: {{ config('app.frontend_url') }}
</x-slot:footer>
</x-mail::layout>
