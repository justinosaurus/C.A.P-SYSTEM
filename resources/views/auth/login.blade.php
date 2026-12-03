@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="auth-wrap"><div class="card">
    <div class="auth-head"><p>College of Information and Computing Sciences</p></div>
    <div class="auth-body">
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus>
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <label for="password" style="margin-top:1rem">Password</label>
        <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
        @error('password')<div class="err">{{ $message }}</div>@enderror
        <div class="auth-step-actions">
            <button class="btn" type="submit">Log in</button>
        </div>
    </form>
    <p class="muted">New applicant? <a href="{{ route('register') }}">Register a student account</a></p>
</div></div></div>
@endsection