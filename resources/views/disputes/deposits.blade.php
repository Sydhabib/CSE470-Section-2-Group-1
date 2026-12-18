@extends('layouts.app')
@section('title', 'Deposit Hold & Release')
@section('header', 'F14 · Deposit Hold & Release')
@section('subheader', 'Rental security deposits locked at PIN handover, released after clean return inspection, or frozen during disputes')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Active Holds</div>
        <div class="stat-v">{{ $totals['held_count'] }}</div>
        <div class="stat-d">{{ $totals['held_total'] }} tokens locked total</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Deposit Portion Held</div>
        <div class="stat-v">{{ $totals['deposit_held'] }}</div>
        <div class="stat-d">Held minus rental fee</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Released Cleanly</div>
        <div class="stat-v">{{ $totals['released_count'] }}</div>
        <div class="stat-d">Returned after inspection</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Split / Forfeited</div>
        <div class="stat-v">{{ $totals['split_count'] }}</div>
        <div class="stat-d">Resolved via dispute</div>
    </div>
</div>

<div class="card">
    <div class="row-actions" style="flex-wrap:wrap;gap:8px;justify-content:space-between">
        <div class="row-actions" style="flex-wrap:wrap;gap:6px">
            @foreach(['all' => 'All', 'held' => 'Held', 'released' => 'Released', 'disputed' => 'Split / Forfeited'] as $key => $label)
                <a class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline' }}" href="{{ route('rentals.deposits', ['status' => $key]) }}">{{ $label }}</a>
            @endforeach
        </div>
        <div class="row-actions" style="flex-wrap:wrap;gap:6px">
            <a class="btn btn-outline btn-sm" href="{{ route('rentals.pre_rental') }}">Pre-Rental (F9)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('rentals.returns') }}">Returns (F10)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('rentals.pin') }}">PIN Handover (F12)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('disputes.index') }}">Disputes (F15)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('escrow.index') }}">Escrow Ledger (F49)</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Rental Security Deposits</div></div>
    <table>
        <thead>
            <tr><th>Rental</th><th>Rental Status</th><th>Borrower</th><th>Owner</th><th>Fee</th><th>Deposit</th><th>Total Hold</th><th>Hold Status</th><th>Settled</th></tr>
        </thead>
        <tbody>
        @forelse($holds as $h)
            @php
                $fee = (int) ($h->rental?->rental_fee ?? 0);
                $deposit = max(0, (int) $h->amount - $fee);
            @endphp
            <tr>
                <td>
                    @if($h->rental)
                        <a href="{{ route('rentals.show', $h->rental) }}" style="color:#93c5fd">#{{ $h->rental_id }} {{ $h->rental->resource?->title ?? 'Deleted resource' }}</a>
                    @else
                        <span class="muted">#{{ $h->rental_id }}</span>
                    @endif
                </td>
                <td><span class="badge b-info">{{ $h->rental?->status ?? '—' }}</span></td>
                <td>{{ $h->payer?->name ?? '—' }}</td>
                <td>{{ $h->payee?->name ?? '—' }}</td>
                <td>{{ $fee }}</td>
                <td>{{ $deposit }}</td>
                <td><strong>{{ $h->amount }}</strong></td>
                <td><span class="badge {{ $h->status === 'held' ? 'b-warn' : ($h->status === 'released' ? 'b-ok' : 'b-bad') }}">{{ $h->status }}</span></td>
                <td>{{ $h->settled_at?->format('d M H:i') ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="muted">No rental deposits match this filter.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection