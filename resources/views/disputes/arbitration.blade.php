@extends('layouts.app')
@section('title', 'Arbitration')
@section('header', 'F50 · Administrative Dispute Arbitration Panel for Escrow Refunds')
@section('subheader', 'Read both inspections and the dispute log, then split the held escrow between owner and borrower')
@section('content')
@forelse($open as $d)
@php $r = $d->rental; $hold = $r->escrow; $pre = $r->inspection('pre'); $post = $r->inspection('post'); $dist = \App\Services\PhotoHasher::distance($pre?->phash, $post?->phash); @endphp
<div class="card">
    <div class="card-header"><div class="card-title">Dispute #{{ $d->id }} · {{ $r->resource->title }} · owner {{ $r->resource->owner->name }} vs borrower {{ $r->borrower->name }}</div><span class="badge b-warn">{{ $d->status }}</span></div>
    <p>{{ $d->reason }} <span class="muted">(claim {{ $d->claimed_amount }})</span></p>
    <dl class="kv section-gap">
        <dt>Escrow held</dt><dd>{{ $hold?->amount ?? 0 }} tokens = fee {{ $r->rental_fee }} + deposit {{ $r->deposit_amount }}</dd>
        <dt>Pre inspection</dt><dd>{{ $pre?->overall_condition ?? 'none' }} · problems: {{ $pre ? collect($pre->checklist)->filter(fn($v)=>!$v)->keys()->join(', ') ?: 'none' : 'n/a' }}</dd>
        <dt>Post inspection</dt><dd>{{ $post?->overall_condition ?? 'none' }} · problems: {{ $post ? collect($post->checklist)->filter(fn($v)=>!$v)->keys()->join(', ') ?: 'none' : 'n/a' }}</dd>
        <dt>Photo hash distance</dt><dd>{{ $dist ?? 'n/a' }} · {{ \App\Services\PhotoHasher::verdict($dist) }}</dd>
    </dl>
    <table class="section-gap"><tbody>@foreach($d->events as $e)<tr><td class="muted">{{ $e->created_at->format('d M H:i') }}</td><td>{{ $e->actor->name ?? 'System' }}</td><td>{{ $e->action }}</td><td>{{ $e->note }}</td></tr>@endforeach</tbody></table>
    @if($hold && $hold->status === 'held')
    <form method="POST" action="{{ route('arbitration.resolve', $d) }}" class="form-grid section-gap">@csrf
        <div><label>Tokens to owner (fee {{ $r->rental_fee }} + damages)</label><input type="number" name="to_owner" min="0" max="{{ $hold->amount }}" value="{{ min($hold->amount, $r->rental_fee + $d->claimed_amount) }}" required></div>
        <div><label>Rest goes back to the borrower</label><input disabled value="of {{ $hold->amount }}"></div>
        <div style="grid-column: span 2"><label>Decision note</label><input name="note" required placeholder="Why this split"></div>
        <div><button class="btn btn-primary" style="width:100%">Resolve & settle escrow</button></div>
    </form>
    @endif
</div>
@empty
<div class="card"><p class="muted">No open disputes.</p></div>
@endforelse
<div class="card">
    <div class="card-header"><div class="card-title">Recently resolved</div></div>
    <table><thead><tr><th>#</th><th>Item</th><th>Borrower</th><th>Damages to owner</th><th>Refund</th><th>Note</th></tr></thead><tbody>
    @foreach($done as $d)<tr><td>{{ $d->id }}</td><td>{{ $d->rental->resource->title }}</td><td>{{ $d->rental->borrower->name }}</td><td>{{ $d->awarded_to_owner }}</td><td>{{ $d->refunded_to_borrower }}</td><td>{{ $d->resolution_note }}</td></tr>@endforeach
    </tbody></table>
</div>
@endsection
