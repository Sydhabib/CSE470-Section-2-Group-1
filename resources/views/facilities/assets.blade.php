@extends('layouts.app')
@section('title', 'AV Equipment')
@section('header', 'F38 · Technical Equipment & AV Asset Lending Logger')
@section('subheader', 'Issue and receive projectors, mics, cameras and laptops. Anyone with an overdue item cannot borrow more.')
@section('content')
@php $canIssue = auth()->user()->hasPermission('assets.issue'); @endphp
<div class="card">
    <div class="card-header"><div class="card-title">Assets</div><a class="btn btn-outline btn-sm" href="{{ route('assets.overdue') }}">Overdue & late fees (F39)</a></div>
    <table><thead><tr><th>Tag</th><th>Name</th><th>Category</th><th>Status</th><th>With</th><th>Late fee/day</th><th>{{ $canIssue ? 'Issue' : '' }}</th></tr></thead><tbody>
    @foreach($assets as $a)
        @php $open = $a->loans->first(); @endphp
        <tr><td class="mono">{{ $a->asset_tag }}</td><td>{{ $a->name }}</td><td>{{ $a->category }}</td><td><span class="badge {{ $a->status==='available'?'b-ok':($a->status==='on_loan'?'b-warn':'b-bad') }}">{{ $a->status }}</span></td>
        <td>@if($open){{ $open->borrower->name }}<div class="muted">due {{ $open->due_at->format('d M H:i') }}</div>@endif</td><td>{{ $a->daily_late_fee }}</td>
        <td>@if($canIssue && $a->status === 'available')
            <form method="POST" action="{{ route('assets.issue', $a) }}" class="row-actions">@csrf<select name="borrower_id">@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select><input type="datetime-local" name="due_at" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}"><button class="btn btn-primary btn-sm">Issue</button></form>
        @elseif($canIssue && $open)
            <form method="POST" action="{{ route('assets.receive', $open) }}" class="row-actions">@csrf @method('PATCH')<select name="return_condition"><option value="good">good</option><option value="minor_damage">minor damage</option><option value="damaged">damaged</option></select><button class="btn btn-success btn-sm">Receive</button></form>
        @endif</td></tr>
    @endforeach
    </tbody></table>
</div>
@if($canIssue)
<div class="card">
    <div class="card-header"><div class="card-title">Register an asset</div></div>
    <form method="POST" action="{{ route('assets.store') }}" class="form-grid">@csrf
        <div><label>Tag</label><input name="asset_tag" placeholder="AV-PRJ-04" required></div><div><label>Name</label><input name="name" required></div>
        <div><label>Category</label><select name="category"><option>projector</option><option>microphone</option><option>camera</option><option>laptop</option><option>speaker</option><option>cable_kit</option></select></div>
        <div><label>Late fee per day</label><input type="number" name="daily_late_fee" value="30"></div><div><label>Replacement value</label><input type="number" name="replacement_value" value="5000"></div>
        <div><button class="btn btn-outline" style="width:100%">Register</button></div>
    </form>
</div>
@endif
<div class="card">
    <div class="card-header"><div class="card-title">Lending log</div></div>
    <table><thead><tr><th>Asset</th><th>Borrower</th><th>Issued</th><th>Due</th><th>Returned</th><th>Condition</th><th>Late fee</th><th></th></tr></thead><tbody>
    @foreach($loans as $l)<tr><td>{{ $l->asset->asset_tag }}</td><td>{{ $l->borrower->name }}</td><td>{{ $l->issued_at->format('d M H:i') }}</td><td>{{ $l->due_at->format('d M H:i') }}</td><td>{{ $l->returned_at?->format('d M H:i') ?? '-' }}</td><td>{{ $l->return_condition }}</td><td>{{ $l->late_fee ?: '' }}</td>
    <td><a class="btn btn-outline btn-sm" href="{{ route('messages.show', ['asset_loan', $l->id]) }}">Chat</a></td></tr>@endforeach
    </tbody></table>
</div>
@endsection
