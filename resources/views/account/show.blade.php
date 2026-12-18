@extends('layouts.app')
@section('title', 'My Account')
@section('header', 'My Account: Verification, Trust & Wallet')
@section('subheader', 'F1 email verification · F2 ID status · F4 trust score · F48 wallet')
@section('content')
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Email (F1)</div><div class="stat-v">{{ $user->is_verified ? 'Verified' : 'Pending' }}</div><div class="stat-d">{{ $user->email }}</div></div>
    <div class="stat-box"><div class="stat-k">Digital ID (F2)</div><div class="stat-v">{{ ucfirst($user->id_status) }}</div><div class="stat-d">{{ $user->student_id ?? 'No ID submitted' }}</div></div>
    <div class="stat-box"><div class="stat-k">Trust score (F4)</div><div class="stat-v">{{ $trust['score'] }}</div><div class="stat-d">{{ $user->trustLabel() }}</div></div>
    <div class="stat-box"><div class="stat-k">Wallet (F48)</div><div class="stat-v">{{ $wallet->balance() }}</div><div class="stat-d">campus tokens</div></div>
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">F2 · Digital ID Verification Status</div></div>
        <p class="muted">ID submission and document uploads are managed on the dedicated Digital ID Verification page.</p>
        @if($user->id_status === 'approved')
            <div class="alert alert-ok section-gap">Your ID {{ $user->student_id }} is verified.</div>
        @elseif($user->id_status === 'pending')
            <div class="alert alert-ok section-gap">Your ID {{ $user->student_id }} is waiting for admin review.</div>
        @elseif($user->id_status === 'rejected')
            <div class="alert alert-bad section-gap">Rejected: {{ $user->id_review_note }}</div>
        @else
            <p class="muted section-gap">Status: <b>None</b> — no ID submitted yet.</p>
        @endif
        <div class="section-gap">
            <a class="btn btn-primary" href="{{ route('id.show') }}">{{ $user->id_status === 'approved' ? 'View Digital ID Record' : 'Go to Digital ID Verification' }}</a>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">F4 · How your trust score is built</div><a class="btn btn-outline btn-sm" href="{{ route('trust.index') }}">Details</a></div>
        <table><tbody>
        @foreach($trust['rows'] as [$label, $pts])
            <tr><td>{{ $label }}</td><td style="text-align:right;">{{ $pts > 0 ? '+' : '' }}{{ $pts }}</td></tr>
        @endforeach
        <tr><th>Total (0 to 100)</th><th style="text-align:right;">{{ $trust['score'] }}</th></tr>
        </tbody></table>
        <p class="muted section-gap">Your role: <b>{{ $user->role }}</b> · Department: {{ $user->department ?? 'n/a' }} · <a href="{{ route('attendance.myid') }}" style="color:#93c5fd">Show my entrance QR ID</a></p>
    </div>
</div>
@endsection