@section('title', 'Shipping Policy, Cash on Delivery across Pakistan')
@section('meta_description', 'Velto shipping policy: cash on delivery across Pakistan, delivery in 4-5 days, delivery charges and our open box policy.')

<x-policy-page heading="Shipping Policy" intro="We deliver across Pakistan with cash on delivery. This page explains charges, delivery time and what to do when your parcel arrives.">
    <table>
        <tr><th>Where we deliver</th><td>All over Pakistan</td></tr>
        <tr><th>Payment</th><td>Cash on delivery. You pay the courier when you receive your order.</td></tr>
        <tr>
            <th>Delivery charges</th>
            <td>
                @if($shippingCost !== null)
                    @if($shippingCost > 0)
                        Rs. {{ number_format($shippingCost) }} per order.
                    @else
                        Free delivery.
                    @endif
                    @if($freeFrom !== null && $shippingCost > 0)
                        Delivery is <strong>free</strong> on orders of Rs. {{ number_format($freeFrom) }} or more.
                    @endif
                @else
                    Shown at checkout before you place your order.
                @endif
            </td>
        </tr>
        <tr><th>Delivery time</th><td>4 to 5 days after your order is dispatched</td></tr>
    </table>

    <h2>Before we dispatch</h2>
    <p>After you place an order, we contact you by phone or WhatsApp to confirm your size, colour and address. Please keep your phone available. We dispatch your order once it is confirmed.</p>
    <p>Most sizes are ready to dispatch. Some sizes are handmade to order, and these need <strong>2 to 4 working days</strong> to make before dispatch. The product page shows when a size is made to order, and we tell you again when we confirm your order.</p>

    <h2>When your parcel arrives</h2>
    <ul>
        <li>You can <strong>open the box and check your shoes</strong> before you pay the courier.</li>
        <li>Please do not wear the shoes while checking them. Worn shoes cannot be returned or exchanged.</li>
        <li>If the shoes are wrong or damaged, tell us straight away on WhatsApp. See our <a href="{{ route('pages.returns') }}">exchange policy</a>.</li>
    </ul>

    <h2>Delivery problems</h2>
    <p>If the courier cannot reach you or the address is incomplete, delivery may be delayed or the parcel may be returned to us. Please give a full address and a working phone number. Repeated refused or unanswered orders may not be accepted in the future.</p>
    <p>Delivery times are an estimate and can change because of weather, public holidays or courier delays.</p>

    <h2>Questions</h2>
    <p>WhatsApp or call <a href="https://wa.me/923069101633">0306 9101633</a> or email <a href="mailto:veltoleathershoes@gmail.com">veltoleathershoes@gmail.com</a>.</p>
</x-policy-page>
