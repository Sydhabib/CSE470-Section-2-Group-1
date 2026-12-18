@extends('layouts.app')
@section('title', 'Escrow Ledger')
@section('header', 'F49 · Escrow Hold & Release Ledger')
@section('subheader', 'Governance view of locked escrow holds, settlements, and reconciliation against the system escrow ledger account')
@section('content')
@php $escrowBal = \App\Services\LedgerService::escrow()->balance(); @endphp
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Held now</div><div class="stat-v">{{ $totals['held'] }}</div><div class="stat-d">tokens in escrow ({{ auth()->user()->isAdmin() ? 'platform' : 'your holds' }})</div></div>
    <div class="stat-box"><div class="stat-k">Settled</div><div class="stat-v">{{ $totals['settled'] }}</div><div class="stat-d">tokens paid out</div></div>
    <div class="stat-box">
        <div class="stat-k">Escrow account</div>
        <div class="stat-v">{{ $escrowBal }}</div>
        <div class="stat-d">
            @if(auth()->user()->isAdmin())
                {{ (int) $escrowBal === (int) $totals['held'] ? 'reconciled with held total' : 'mismatch vs held (' . $totals['held'] . ')' }}
            @else
                global platform ledger balance
            @endif
        </div>
    </div>
    <div class="stat-box"><div class="stat-k">Holds</div><div class="stat-v">{{ $holds->count() }}</div></div>
</div>
<div class="card">
    <div class="row-actions" style="flex-wrap:wrap;gap:8px">
        <a class="btn btn-outline btn-sm" href="{{ route('rentals.deposits') }}">Rental Deposits (F14)</a>
        <a class="btn btn-outline btn-sm" href="{{ route('wallet.index') }}">Token Ledger (F48)</a>
        @if(auth()->user()->isAdmin())
            <a class="btn btn-outline btn-sm" href="{{ route('arbitration.index') }}">Arbitration Panel (F50)</a>
        @endif
    </div>
</div>
<div class="card">
    <table><thead><tr><th>#</th><th>Rental</th><th>Payer (borrower)</th><th>Payee (owner)</th><th>Amount</th><th>Status</th><th>Settled</th></tr></thead><tbody>
    @forelse($holds as $h)
        <tr><td>{{ $h->id }}</td><td>@if($h->rental)<a href="{{ route('rentals.show', $h->rental) }}" style="color:#93c5fd">#{{ $h->rental_id }} {{ $h->rental->resource?->title ?? 'Deleted resource' }}</a>@endif</td><td>{{ $h->payer?->name ?? '—' }}</td><td>{{ $h->payee?->name ?? '—' }}</td><td>{{ $h->amount }}</td>
        <td><span class="badge {{ $h->status==='held'?'b-warn':($h->status==='released'?'b-ok':'b-bad') }}">{{ $h->status }}</span></td><td>{{ $h->settled_at?->format('d M H:i') ?? '—' }}</td></tr>
    @empty<tr><td colspan="7" class="muted">No escrow holds yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection