<x-mail::message>
# Thanks, {{ $customer }}

Your payment for order **{{ $number }}** went through. We are getting it ready.

<x-mail::table>
| Product | Qty | Total |
|:--------|:---:|------:|
@foreach ($lines as $line)
| {{ $line['name'] }} | {{ $line['quantity'] }} | {{ $line['total'] }} |
@endforeach
| Shipping | | {{ $shipping }} |
| **Total** | | **{{ $total }}** |
</x-mail::table>

<x-mail::button :url="$url">
View your order
</x-mail::button>
</x-mail::message>
