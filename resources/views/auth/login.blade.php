@extends('layouts.app')

@section('title', 'Sign in — Alder & Ember')

@section('content')
<div class="container auth-layout">
    <div class="auth-card">
        <p class="eyebrow">Welcome back</p>
        <h1>Sign in</h1>
        <p class="page-lead">Sign in to see your orders, or to manage the shop if you are staff.</p>

        <form method="POST" action="{{ route('login.store') }}" class="stack-form">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="checkbox-line">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Keep me signed in on this device</span>
            </label>
            <button type="submit" class="button button-primary button-wide">Sign in</button>
        </form>

        <p class="auth-switch">New to Alder &amp; Ember? <a class="text-link" href="{{ route('register') }}">Create an account</a></p>
    </div>
</div>
@endsection
