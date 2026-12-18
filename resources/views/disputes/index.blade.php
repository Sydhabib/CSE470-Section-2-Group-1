@extends('layouts.app')
@section('title', 'Dispute Audit Log')
@section('header', 'F15 · Item Damage & Condition Dispute Audit Log')
@section('subheader', 'Every dispute with its full, time-ordered trail of actions. Entries are only added, never edited.')
@section('content')
@forelse($disputes as $d)
<div class="card">
    <div class="card-header"><div class="card-title">Dispute #{{ $d->id }} · Rental #{{ $d->rental_id }} · {{ $d->rental->resource->title }}</div><span class="badge {{ $d->status==='resolved'?'b-ok':'b-warn' }}">{{ $d->status }}</span></div>
    <p class="muted">Owner {{ $d->rental->resource->owner->name }} · borrower {{ $d->rental->borrower->name }} · raised by {{ $d->raiser->name }} · claim {{ $d->claimed_amount }} tokens</p>
    <p class="section-gap">{{ $d->reason }}</p>
    @if($d->status === 'resolved')<p class="section-gap"><b>Outcome:</b> owner +{{ $d->awarded_to_owner }} damages, borrower refunded {{ $d->refunded_to_borrower }}. {{ $d->resolution_note }}</p>@endif
    <table class="section-gap"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Note</th></tr></thead><tbody>
    @foreach($d->events as $e)<tr><td>{{ $e->created_at->format('d M Y H:i') }}</td><td>{{ $e->actor->name ?? 'System' }}</td><td>{{ $e->action }}</td><td>{{ $e->note }}</td></tr>@endforeach
    </tbody></table>
    <a class="btn btn-outline btn-sm section-gap" href="{{ route('rentals.show', $d->rental) }}">Open rental</a>
</div>
@empty
<div class="card"><p class="muted">No disputes involve you.</p></div>
@endforelse
@endsection
