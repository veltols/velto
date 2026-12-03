@section('title', 'About Velto, Handmade Leather Shoes from Lahore')
@section('meta_description', 'Velto makes handmade men\'s leather shoes in Lahore, Pakistan. Learn how our loafers, formal shoes and slippers are made and how to order.')
@push('seo')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'Velto Leather Shoes',
    'url' => url('/'),
    'logo' => url('images/headerlogo.png'),
    'email' => 'veltoleathershoes@gmail.com',
    'telephone' => '+92 306 9101633',
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Shop# 117, Abid Market, Qainchi, Ferozepur Road', 'addressLocality' => 'Lahore', 'postalCode' => '54600', 'addressCountry' => 'PK'],
    'hasMap' => 'https://share.google/7vv14qTnUz1clWd80',
    'sameAs' => ['https://www.facebook.com/p/Velto-LS-61567129000247/', 'https://www.instagram.com/velto_ls/', 'https://www.tiktok.com/@velto.ls'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

<x-policy-page heading="About Velto" intro="Velto Leather Shoes makes handmade leather shoes for men in Lahore and delivers them across Pakistan.">
    <h2>Handmade, in small batches</h2>
    <p>Every pair of Velto shoes is handmade in small batches. We make loafers, suede loafers, formal shoes and slippers for men who want comfortable shoes with a clean, classic look.</p>

    <h2>Handmade leather shoes in Lahore</h2>
    <p>Our handmade leather shoes are made in Lahore and sent to customers in every city of Pakistan. Because each pair is handmade, we can make some sizes to order and keep the finish clean and neat.</p>

    <h2>What we make</h2>
    <ul>
        <li><a href="{{ route('shop.category', 'mens-leather-loafers') }}">Men's leather loafers</a></li>
        <li><a href="{{ route('shop.category', 'mens-suede-loafers') }}">Men's suede loafers</a></li>
        <li><a href="{{ route('shop.category', 'mens-formal-shoes') }}">Men's formal shoes</a></li>
        <li><a href="{{ route('shop.category', 'mens-slippers') }}">Men's slippers</a></li>
        <li><a href="{{ route('shop.category', 'mens-chelsea-boots') }}">Men's Chelsea boots</a></li>
        <li><a href="{{ route('shop.category', 'mens-khari-chappal') }}">Men's Khari chappal</a></li>
    </ul>
    <p>Because our shoes are handmade, small differences in colour, grain and texture are normal and show that each pair is made by hand. Some sizes are made to order, so they need a few extra working days before dispatch. We tell you this when you order.</p>

    <h2>Winter leather shoes</h2>
    <p>For winter, our <a href="{{ route('shop.category', 'mens-chelsea-boots') }}">Chelsea boots</a> and closed leather loafers and formal shoes cover the ankle or the whole foot and look smart with trousers, coats and suits. Pick a size that leaves room for socks.</p>

    <h2>How to order</h2>
    <p>Choose your shoes and size on our website and place your order with cash on delivery. We confirm your order by phone or WhatsApp before we dispatch it. You can open the parcel and check your shoes before you pay the courier. Read more in our <a href="{{ route('pages.shipping') }}">shipping policy</a> and <a href="{{ route('pages.returns') }}">exchange policy</a>.</p>

    <h2>Visit or contact us</h2>
    <p>Shop# 117, Abid Market, Qainchi, Ferozepur Road, Lahore 54600. <a href="https://share.google/7vv14qTnUz1clWd80" target="_blank" rel="noopener">View on Google Maps</a><br>WhatsApp and phone: <a href="https://wa.me/923069101633">0306 9101633</a><br>Email: <a href="mailto:veltoleathershoes@gmail.com">veltoleathershoes@gmail.com</a></p>
    <p>See our <a href="{{ route('pages.contact') }}">contact page</a> for more details.</p>
</x-policy-page>
