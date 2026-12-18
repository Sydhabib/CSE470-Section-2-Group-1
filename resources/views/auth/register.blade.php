@extends('layouts.guest')
@section('title', 'Register')
@section('content')
<h1>Create your account</h1>
<p class="sub">F1: only institutional emails are accepted ({{ collect($domains)->map(fn ($d) => '@'.$d)->join(', ') }}). Students use <b>@g.bracu.ac.bd</b>, faculty use <b>@bracu.ac.bd</b>. We send a 6-digit code to confirm the address.</p>
<form method="POST" action="{{ route('register.post') }}">
    @csrf
    <label>Full name</label><input name="name" value="{{ old('name') }}" required>
    <label>Institutional email</label><input type="email" name="email" value="{{ old('email') }}" placeholder="name@g.bracu.ac.bd" required>
    <label>Department</label><input name="department" value="{{ old('department', 'CSE') }}" required>
    <label>Password (8+ characters)</label><input type="password" name="password" required>
    <label>Confirm password</label><input type="password" name="password_confirmation" required>
    <button class="btn">Create account</button>
</form>
<div class="foot">Already registered? <a href="{{ route('login') }}">Sign in</a></div>
@endsection
