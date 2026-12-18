@extends('layouts.app')
@section('title', 'Pre-Rental Photo Checklist')
@section('header', 'F9 · Pre-Rental Photo Checklist')
@section('subheader', ($isAdmin ? 'Campus-wide view · ' : '') . 'Owner records the pre-handover checklist & photo before the pickup PIN can be confirmed')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Awaiting Pre-Check</div>
        <div class="stat-v">{{ $pending->count() }}</div>
        <div class="stat-d">Approved, no photo yet</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Completed</div>
        <div class="stat-v">{{ $recorded->count() }}</div>
        <div class="stat-d">Pre-rental saved</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Checklist Items</div>
        <div class="stat-v">{{ count($checklistLabels) }}</div>
        <div class="stat-d">Per inspection</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Quick Links</div>
        <div class="stat-v"><a href="{{ route('rentals.index') }}" style="color:#93c5fd;font-size:16px">My Rentals</a></div>
        <div class="stat-d"><a href="{{ route('rentals.returns') }}" style="color:#93c5fd">F10 Returns</a> · <a href="{{ route('rentals.hashes') }}" style="color:#93c5fd">F11 Hashes</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Pending Pre-Rental Inspections</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Owner</th><th>Borrower</th><th>Dates</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($pending as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->resource?->title ?? 'Deleted item' }}</td>
                <td>{{ $r->resource?->owner?->name ?? 'Unknown' }}</td>
                <td>{{ $r->borrower?->name ?? 'Unknown' }}</td>
                <td>{{ $r->start_date->format('d M') }} to {{ $r->end_date->format('d M') }}</td>
                <td><a class="btn btn-primary btn-sm" href="{{ route('rentals.show', $r) }}">Record Checklist</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No approved rentals are waiting for a pre-rental checklist. <a href="{{ route('resources.index') }}" style="color:#93c5fd">Browse the catalog</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Recorded Pre-Rental Checklists</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Checks Passed</th><th>Condition</th><th>Inspector</th><th>Recorded</th><th></th></tr></thead>
        <tbody>
        @forelse($recorded as $r)
            @php
                $insp = $r->inspection('pre');
                $checks = is_array($insp?->checklist) ? $insp->checklist : [];
                $passed = 0;
                foreach ($checklistLabels as $k => $label) {
                    if ($checks[$k] ?? false) $passed++;
                }
                $total = count($checklistLabels);
            @endphp
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->resource?->title ?? 'Deleted item' }}</td>
                <td><span class="badge {{ $passed === $total ? 'b-ok' : 'b-warn' }}">{{ $passed }}/{{ $total }} OK</span></td>
                <td>{{ $insp?->overall_condition ?? 'n/a' }}</td>
                <td>{{ $insp?->inspector?->name ?? 'Unknown' }}</td>
                <td>{{ $insp?->created_at?->format('d M H:i') ?? '—' }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No pre-rental inspections recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection