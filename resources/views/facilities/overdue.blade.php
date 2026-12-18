@extends('layouts.app')
@section('title', 'Overdue & late fees')
@section('header', 'F39 · Overdue Asset Penalty & Late Fee Calculation Engine')
@section('subheader')Grace period {{ \App\Http\Controllers\AssetController::GRACE_HOURS }} h; then the daily fee for every started day late, doubled after 7 days; capped at the replacement value. Charged to the borrower's wallet on return.@endsection
@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Items out now (fee if returned now)</div></div>
    <table><thead><tr><th>Asset</th><th>Borrower</th><th>Due</th><th>Days late</th><th>Fee so far</th></tr></thead><tbody>
    @forelse($open as $l)<tr><td>{{ $l->asset->name }}</td><td>{{ $l->borrower->name }}</td><td>{{ $l->due_at->format('d M H:i') }}</td>
        <td>@if($l->calc['days'])<span class="badge b-bad">{{ $l->calc['days'] }}</span>@else<span class="badge b-ok">on time</span>@endif</td><td>{{ $l->calc['fee'] }}{{ $l->calc['capped'] ? ' (cap)' : '' }}</td></tr>
    @empty<tr><td colspan="5" class="muted">Nothing is out.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Fees charged</div></div>
    <table><thead><tr><th>Asset</th><th>Borrower</th><th>Due</th><th>Returned</th><th>Fee</th></tr></thead><tbody>
    @forelse($charged as $l)<tr><td>{{ $l->asset->name }}</td><td>{{ $l->borrower->name }}</td><td>{{ $l->due_at->format('d M H:i') }}</td><td>{{ $l->returned_at->format('d M H:i') }}</td><td>{{ $l->late_fee }}</td></tr>
    @empty<tr><td colspan="5" class="muted">No late fees yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
