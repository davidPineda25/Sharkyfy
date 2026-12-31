<x-mail::message :mail="$message" preheader="It works for {{ $minutes }} minutes.">
# Let's get you back in

Hello {{ $customer }}, type this code in the store and choose a new password.

<x-mail::code>{{ $code }}</x-mail::code>

It works once, for **{{ $minutes }} minutes**. Your password stays the same until you use it.

<x-mail::panel>
**Not you?** Ignore this email and nothing changes. Never share the code: nobody at Sharkyfy will ask for it.
</x-mail::panel>
</x-mail::message>
