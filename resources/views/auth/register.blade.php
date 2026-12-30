@extends('layouts.app')

@section('title', 'Create an account — Alder & Ember')

@section('content')
<div class="container auth-layout">
    <div class="auth-card">
        <p class="eyebrow">Join the shop</p>
        <h1>Create an account</h1>
        <p class="page-lead">Keep track of your orders and check out faster next time. You can always check out as a guest too.</p>

        <form method="POST" action="{{ route('register.store') }}" class="stack-form">
            @csrf
            <div class="form-group">
                <label class="form-label" for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="120">
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password <span class="muted">(at least 8 characters)</span></label>
                <input id="password" type="password" name="password" required autocomplete="new-password">
            </div>
            <div class="form-group">
                <label class="form-label" for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button type="submit" class="button button-primary button-wide">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a class="text-link" href="{{ route('login') }}">Sign in</a></p>
    </div>
</div>
@endsection
