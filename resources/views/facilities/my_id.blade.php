@extends('layouts.app')
@section('title', 'My ID')
@section('header', 'My CampusSphere ID (entrance QR)')
@section('subheader', 'Signed with the server key and valid for about one minute, so screenshots cannot be reused. The page refreshes itself.')
@push('head')<meta http-equiv="refresh" content="30">@endpush
@section('content')
<div class="card" style="text-align:center;max-width:420px">
    <div style="background:#fff;display:inline-block;padding:12px;border-radius:12px">{!! $qr !!}</div>
    <h3 class="section-gap">{{ $u->name }}</h3>
    <p class="muted">{{ $u->role }} · {{ $u->student_id ?? 'no ID' }} · ID {{ $u->id_status }}</p>
</div>
@endsection
