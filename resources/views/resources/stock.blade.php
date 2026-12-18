@extends('layouts.app')
@section('title', 'Stock Tracker')
@section('header', 'F7 · Real-Time Physical Item Stock & Availability Tracker')
@section('subheader', 'Units free right now, out with borrowers, reserved for later, and waiting for owner approval. Refreshes every 30 seconds.')
@push('head')<meta http-equiv="refresh" content="30">@endpush
@section('content')
<div class="card">
    <table>
        <thead><tr><th>Item</th><th>Owner</th><th>Total</th><th>Free now</th><th>Out now</th><th>Reserved later</th><th>Requests waiting</th><th>Stock</th></tr></thead>
        <tbody>
        @foreach($resources as $r)
            <tr>
                <td><a href="{{ route('resources.show', $r) }}" style="color:#93c5fd">{{ $r->title }}</a> @unless($r->is_listed)<span class="badge b-warn">hidden</span>@endunless</td>
                <td>{{ $r->owner->name }}</td><td>{{ $r->quantity }}</td>
                <td><span class="badge {{ $r->free_now > 0 ? 'b-ok' : 'b-bad' }}">{{ $r->free_now }}</span></td>
                <td>{{ $r->out_now }}</td><td>{{ $r->reserved }}</td><td>{{ $r->waiting }}</td>
                <td style="width:140px"><div class="bar"><span style="width:{{ $r->quantity ? round($r->free_now / $r->quantity * 100) : 0 }}%"></span></div></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="muted section-gap">Last updated {{ now()->format('H:i:s') }}.</p>
</div>
@endsection
