<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <script>try { document.documentElement.dataset.storeTheme = localStorage.getItem("store-theme") === "dark" ? "dark" : "light"; } catch(e) {}</script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $noindex ? 'noindex,follow' : 'index,follow' }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    @if($ogImage)<meta property="og:image" content="{{ url($ogImage) }}">@endif
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('assets/storefront.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('assets/rich-content.css') }}">
    <script defer src="{{ \App\Support\AssetUrl::versioned('assets/store.js') }}"></script>
    @if(config('analytics.enabled'))
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="barin-analytics" content="{{ route('analytics.event', [], false) }}">
        <script defer src="{{ \App\Support\AssetUrl::versioned('assets/analytics.js') }}"></script>
    @endif
    @if($schema)<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>@endif
</head>
<body @class(['home-page' => $mode === 'home', 'home-with-hero' => $mode === 'home' && $homeHero, 'theme-'.$theme => $theme])>
<a class="skip" href="#main">رفتن به محتوا</a>
<header class="store-header">
    @include('store.rate-bar')
    <div class="site-masthead wrap">
        <a class="site-brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/logo.webp') }}" alt="{{ $brand ?? 'برین‌زر' }}" width="125" height="91">
        </a>
        <nav class="store-nav" aria-label="انواع طلا">
            <a href="{{ route('shop.index', $filters) }}" @if($mode === 'catalog' && !$category) aria-current="page" @endif>همهٔ طلاها</a>
            @foreach($categories as $key => $label)
                <a href="{{ route('shop.category', ['category' => $key] + $filters) }}" @if($mode === 'catalog' && $category === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form class="site-search" role="search" method="get" action="{{ route('shop.index', [], false) }}">
            <input type="search" name="q" aria-label="جست‌وجو در محصولات" value="{{ $filters['q'] ?? '' }}" placeholder="جست‌وجو در محصولات">
            <button type="submit" aria-label="جست‌وجو"><span class="search-mark" aria-hidden="true"></span></button>
        </form>
        <div class="site-actions">
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="تغییر حالت روشن و تاریک" aria-pressed="false">◐</button>
            <a class="site-account" href="{{ route(auth()->check() ? 'account.index' : 'account.login') }}" aria-label="{{ auth()->check() ? 'حساب کاربری' : 'ورود و ثبت‌نام' }}">{{ auth()->check() ? 'حساب' : 'ورود' }}</a>
            <a class="site-basket" href="{{ route('cart.show') }}" aria-label="سبد خرید، {{ $cart->count() }} محصول">
                <span class="bag-mark" aria-hidden="true"></span>
                <span class="basket-label">سبد خرید</span>
                <span class="basket-count" aria-hidden="true">{{ $cart->count() }}</span>
            </a>
        </div>
    </div>
</header>
<main id="main">
    @if(session('notice') || $errors->any())
        <div class="wrap feedback">
            @if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
            @if($errors->any())
                <ul class="notice errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            @endif
        </div>
    @endif
    @yield('content')
</main>
<footer class="store-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            <span class="foil-mark" aria-hidden="true"></span>
            <strong>{{ $brand ?? 'گالری طلای برین‌زر' }}</strong>
            <div class="footer-description rich-content">{{ $footer }}</div>
        </div>
        <nav class="footer-links" aria-label="پیوندهای فروشگاه">
            <a href="{{ route('shop.index') }}">ویترین طلا</a>
            <a href="{{ route('page.show', 'guide') }}">راهنمای خرید</a>
            <a href="{{ route('admin.index') }}">مدیریت</a>
        </nav>
        <address class="footer-contact" id="store-contact">
            <strong>نشانی گالری برین‌زر</strong>
            <p>{{ $contact['address'] }}</p>
            <a href="tel:{{ $contact['dial'] }}">تلفن <bdi>{{ $contact['phone'] }}</bdi></a>
        </address>
    </div>
</footer>
</body>
</html>
