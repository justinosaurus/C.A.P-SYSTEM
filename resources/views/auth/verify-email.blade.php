@extends('layouts.app')
@section('title', 'Email verification')
@section('content')
<div class="auth-wrap"><div class="card">
    <div class="auth-head"><h2>Email verification</h2><p>Local presentation mode</p></div>
    <div class="auth-body">
        <p>Email verification is disabled for this offline presentation. Accounts created here can sign in immediately.</p>
        <p><a class="btn" href="{{ route('login') }}">Continue to login</a></p>
    </div>
</div></div>
@endsection