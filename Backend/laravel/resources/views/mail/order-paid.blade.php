<x-mail::message :mail="$message" preheader="Order {{ $number }}, {{ $total }}.">
# Thanks, {{ $customer }}

Your payment for order **{{ $number }}** went through. We are getting it ready.

<x-mail::table>
| Product | Qty | Total |
|:--------|:---:|------:|
@foreach ($lines as $line)
| {{ $line['name'] }} | {{ $line['quantity'] }} | {{ $line['total'] }} |
@endforeach
@if ($discount)
| Discount | | -{{ $discount }} |
@endif
| Shipping | | {{ $shipping }} |
| **Total** | | **{{ $total }}** |
</x-mail::table>

<x-mail::button :url="$url">
View your order
</x-mail::button>
</x-mail::message>
