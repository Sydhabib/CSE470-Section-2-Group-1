@extends('layouts.guest')
@section('title', 'Verify email')
@section('content')
<h1>Verify your email</h1>
<p class="sub">We sent a 6-digit code to <b>{{ auth()->user()->email }}</b>. It expires in 15 minutes.</p>
@if(session('demo_code'))
    <div class="ok">Local demo mode (no mail server): your code is <b>{{ session('demo_code') }}</b>. It is also written to storage/logs/laravel.log.</div>
@endif
<form method="POST" action="{{ route('verify.post') }}">
    @csrf
    <label>Verification code</label><input name="code" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus>
    <button class="btn">Verify</button>
</form>
<form method="POST" action="{{ route('verify.resend') }}">@csrf<button class="linkbtn">Send a new code</button></form>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="linkbtn">Sign out</button></form>
@endsection
