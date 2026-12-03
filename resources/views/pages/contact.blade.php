@section('title', 'Contact Velto Leather Shoes')
@section('meta_description', 'Contact Velto Leather Shoes in Lahore by WhatsApp, phone or email for orders, sizes and exchanges.')

<x-policy-page heading="Contact Us" intro="Questions about an order, a size or an exchange? We are happy to help.">
    <table>
        <tr><th>WhatsApp and phone</th><td><a href="https://wa.me/923069101633">0306 9101633</a></td></tr>
        <tr><th>Email</th><td><a href="mailto:veltoleathershoes@gmail.com">veltoleathershoes@gmail.com</a></td></tr>
        <tr><th>Address</th><td>Shop# 117, Abid Market, Qainchi, Ferozepur Road, Lahore 54600, Pakistan<br><a href="https://share.google/7vv14qTnUz1clWd80" target="_blank" rel="noopener">View our location on Google Maps</a></td></tr>
        <tr><th>Instagram</th><td><a href="https://www.instagram.com/velto_ls/" target="_blank" rel="noopener">@velto_ls</a></td></tr>
        <tr><th>TikTok</th><td><a href="https://www.tiktok.com/@velto.ls" target="_blank" rel="noopener">@velto.ls</a></td></tr>
        <tr><th>Facebook</th><td><a href="https://www.facebook.com/p/Velto-LS-61567129000247/" target="_blank" rel="noopener">Velto LS</a></td></tr>
    </table>

    <h2>When you message us</h2>
    <p>Please send your <strong>order number</strong> (it starts with ORD-), your name and your phone number. For an exchange, also send a photo of the shoes and the size you need.</p>

    <h2>Useful pages</h2>
    <ul>
        <li><a href="{{ route('pages.shipping') }}">Shipping policy</a></li>
        <li><a href="{{ route('pages.returns') }}">Exchange policy</a></li>
        <li><a href="{{ route('pages.privacy') }}">Privacy policy</a></li>
    </ul>
</x-policy-page>
