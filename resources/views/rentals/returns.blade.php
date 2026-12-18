@extends('layouts.app')
@section('title', 'Post-Rental Inspection')
@section('header', 'F10 · Post-Rental Inspection')
@section('subheader', ($isAdmin ? 'Campus-wide view · ' : '') . 'Owner records the return checklist & photo before the return PIN releases escrow or opens a dispute')
@section('content')
@php $badge = fn($s) => ['requested'=>'b-info','approved'=>'b-warn','active'=>'b-warn','returned'=>'b-info','closed'=>'b-ok','disputed'=>'b-bad','rejected'=>'b-bad','cancelled'=>'b-bad'][$s] ?? 'b-info'; @endphp

<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Awaiting Return Check</div>
        <div class="stat-v">{{ $pending->count() }}</div>
        <div class="stat-d">Active rentals out now</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Inspected Returns</div>
        <div class="stat-v">{{ $recorded->count() }}</div>
        <div class="stat-d">Post-rental saved</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Disputed</div>
        <div class="stat-v">{{ $recorded->where('status', 'disputed')->count() }}</div>
        <div class="stat-d">Sent to arbitration</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Quick Links</div>
        <div class="stat-v"><a href="{{ route('rentals.index') }}" style="color:#93c5fd;font-size:16px">My Rentals</a></div>
        <div class="stat-d"><a href="{{ route('rentals.pre_rental') }}" style="color:#93c5fd">F9 Pre-Check</a> · <a href="{{ route('disputes.index') }}" style="color:#93c5fd">F15 Disputes</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Active Rentals Waiting on Return Inspection</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Owner</th><th>Borrower</th><th>Return Due</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($pending as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->resource?->title ?? 'Deleted item' }}</td>
                <td>{{ $r->resource?->owner?->name ?? 'Unknown' }}</td>
                <td>{{ $r->borrower?->name ?? 'Unknown' }}</td>
                <td>{{ $r->end_date->format('d M Y') }}</td>
                <td><a class="btn btn-primary btn-sm" href="{{ route('rentals.show', $r) }}">Inspect Return</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No active rentals are waiting for a post-rental inspection.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Recorded Post-Rental Inspections</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Checks Passed</th><th>Condition</th><th>Status</th><th>Recorded</th><th></th></tr></thead>
        <tbody>
        @forelse($recorded as $r)
            @php
                $insp = $r->inspection('post');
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
                <td><span class="badge {{ $passed === $total ? 'b-ok' : 'b-bad' }}">{{ $passed }}/{{ $total }} OK</span></td>
                <td>{{ $insp?->overall_condition ?? 'n/a' }}</td>
                <td><span class="badge {{ $badge($r->status) }}">{{ $r->status }}</span></td>
                <td>{{ $insp?->created_at?->format('d M H:i') ?? '—' }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No post-rental inspections recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection