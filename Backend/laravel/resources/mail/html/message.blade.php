@props(['mail', 'preheader'])
<x-mail::layout>
<x-slot:header>
<tr>
<td class="header">
<div class="preheader">{{ $preheader }}</div>
<a href="{{ config('app.frontend_url') }}"><img src="{{ $mail->embed(resource_path('mail/header.jpg')) }}" width="570" alt="Sharkyfy"></a>
</td>
</tr>
</x-slot:header>

{!! $slot !!}

<x-slot:footer>
<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center">
<p><a href="{{ config('app.frontend_url') }}/shop">Shop</a> &nbsp;&nbsp;&nbsp; <a href="{{ config('app.frontend_url') }}/account/orders">Your orders</a> &nbsp;&nbsp;&nbsp; <a href="{{ config('app.frontend_url') }}/support">Help</a></p>
<p>© {{ date('Y') }} Sharkyfy. This address only sends messages. For questions, use the help page.</p>
</td>
</tr>
</table>
</td>
</tr>
</x-slot:footer>
</x-mail::layout>
