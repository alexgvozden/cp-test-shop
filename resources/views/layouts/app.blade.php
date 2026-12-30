@extends('layouts.base')

@section('body')
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Alder & Ember — home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="40" height="40">
                    <circle cx="24" cy="24" r="23" fill="#2f241d"/>
                    <path d="M24 9c4.5 5 8 9 8 14a8 8 0 0 1-16 0c0-5 3.5-9 8-14z" fill="#e0873f"/>
                    <path d="M24 17c2.2 2.6 3.8 4.7 3.8 7.2a3.8 3.8 0 0 1-7.6 0c0-2.5 1.6-4.6 3.8-7.2z" fill="#fbe9c8"/>
                    <path d="M14 35c3-1.6 6-2.4 10-2.4s7 .8 10 2.4" fill="none" stroke="#d9c7ad" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-text">
                <span class="brand-name">Alder &amp; Ember</span>
                <span class="brand-tag">Coffee, tea &amp; brewing gear</span>
            </span>
        </a>

        <div class="header-actions">
            <form class="header-search" action="{{ route('search') }}" method="GET" role="search">
                <label class="sr-only" for="header-search-input">Search the shop</label>
                <input id="header-search-input" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Search coffee, tea, gear">
                <button type="submit" aria-label="Search">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 16l4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
            </form>

            <a class="header-link header-cart" href="{{ route('cart.index') }}">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M5 8h14l-1.2 11.2a1.5 1.5 0 0 1-1.5 1.3H7.7a1.5 1.5 0 0 1-1.5-1.3L5 8z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
                <span>Basket</span>
                <span class="cart-count">{{ cart()->count() }}</span>
            </a>

            @auth
                <a class="header-link" href="{{ route('account.orders') }}">My orders</a>
                @if(auth()->user()->is_staff)
                    <a class="header-link" href="{{ route('staff.dashboard') }}">Staff</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="link-button">Sign out</button>
                </form>
            @else
                <a class="header-link" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </div>

    <nav class="main-nav" aria-label="Shop categories">
        <div class="container main-nav-inner">
            <a href="{{ route('shop.index') }}">All products</a>
            @foreach($navCategories as $navCategory)
                <a href="{{ route('category.show', $navCategory) }}" @class(['is-active' => request()->routeIs('category.show') && request()->route('category')?->is($navCategory)])>{{ $navCategory->name }}</a>
            @endforeach
        </div>
    </nav>
</header>

<main id="main" class="site-main">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <p class="footer-name">Alder &amp; Ember</p>
            <p>Small-batch coffee, whole-leaf tea and honest brewing gear, roasted and packed in Bristol and sent across the UK.</p>
        </div>
        <div>
            <p class="footer-heading">Shop</p>
            <ul class="footer-list">
                @foreach($navCategories as $navCategory)
                    <li><a href="{{ route('category.show', $navCategory) }}">{{ $navCategory->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="footer-heading">Help</p>
            <ul class="footer-list">
                <li><a href="{{ route('cart.index') }}">Basket</a></li>
                <li><a href="{{ route('account.orders') }}">My orders</a></li>
                <li><a href="{{ route('login') }}">Sign in</a></li>
                <li><a href="{{ route('search') }}">Search</a></li>
            </ul>
        </div>
        <div>
            <p class="footer-heading">Visit &amp; delivery</p>
            <p>14 Market Lane<br>Bristol BS1 4QA</p>
            <p>Mon–Sat, 8am–5pm<br>Free standard UK delivery over £40.</p>
        </div>
    </div>
    <div class="container footer-base">
        <p>&copy; {{ date('Y') }} Alder &amp; Ember. Prices include VAT.</p>
        <p>Pay on invoice, or pay in the shop when you collect.</p>
    </div>
</footer>
@endsection
