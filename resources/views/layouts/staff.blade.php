@extends('layouts.base')

@section('body-class', 'staff-body')

@section('body')
<a class="skip-link" href="#main">Skip to content</a>

<header class="staff-header">
    <div class="container staff-header-inner">
        <a class="staff-brand" href="{{ route('staff.dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="34" height="34">
                    <circle cx="24" cy="24" r="23" fill="#2f241d"/>
                    <path d="M24 9c4.5 5 8 9 8 14a8 8 0 0 1-16 0c0-5 3.5-9 8-14z" fill="#e0873f"/>
                    <path d="M24 17c2.2 2.6 3.8 4.7 3.8 7.2a3.8 3.8 0 0 1-7.6 0c0-2.5 1.6-4.6 3.8-7.2z" fill="#fbe9c8"/>
                </svg>
            </span>
            <span>Alder &amp; Ember <small>Staff</small></span>
        </a>

        <nav class="staff-nav" aria-label="Staff">
            <a href="{{ route('staff.dashboard') }}" @class(['is-active' => request()->routeIs('staff.dashboard')])>Dashboard</a>
            <a href="{{ route('staff.orders.index') }}" @class(['is-active' => request()->routeIs('staff.orders.*')])>Orders</a>
            <a href="{{ route('staff.products.index') }}" @class(['is-active' => request()->routeIs('staff.products.*')])>Products</a>
            <a href="{{ route('staff.discounts.index') }}" @class(['is-active' => request()->routeIs('staff.discounts.*')])>Discount codes</a>
            <a href="{{ route('staff.mails.index') }}" @class(['is-active' => request()->routeIs('staff.mails.*')])>Sent mails</a>
        </nav>

        <div class="staff-header-actions">
            <a class="header-link" href="{{ route('home') }}">View shop</a>
            <span class="staff-user">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}" class="inline-form">
                @csrf
                <button type="submit" class="link-button link-button-light">Sign out</button>
            </form>
        </div>
    </div>
</header>

<main id="main" class="site-main staff-main">
    @include('partials.flash')
    @yield('content')
</main>
@endsection
