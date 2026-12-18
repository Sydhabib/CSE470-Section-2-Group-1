@extends('layouts.app')
@section('title', 'Occupancy')
@section('header', 'F43 · Live Shuttle Occupancy & Passenger Capacity Monitor')
@section('subheader', 'Drivers log boarding and alighting at each stop; boarding over capacity is refused. Refreshes every 15 seconds.')
@push('head')<meta http-equiv="refresh" content="15">@endpush
@section('content')
<div class="grid-3">
@foreach($vehicles as $v)
    <div class="card">
        <div class="card-header"><div class="card-title">{{ $v->plate }}</div><span class="badge {{ $v->status==='in_service'?'b-ok':'b-info' }}">{{ $v->status }}</span></div>
        <p class="muted">Route {{ $v->route?->code ?? '-' }}</p>
        <div class="stat-v section-gap">{{ $v->occupancy }} / {{ $v->capacity }}</div>
        <div class="bar section-gap"><span style="width:{{ $v->loadPercent() }}%;background:{{ $v->loadPercent() >= 90 ? '#ef4444' : ($v->loadPercent() >= 70 ? '#f59e0b' : '#10b981') }}"></span></div>
        <p class="muted section-gap">{{ $v->loadPercent() >= 90 ? 'Full or nearly full: wait for the next bus' : ($v->capacity - $v->occupancy).' seats free' }}</p>
    </div>
@endforeach
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Boarding log</div></div>
    <table><thead><tr><th>Time</th><th>Vehicle</th><th>Stop</th><th>On</th><th>Off</th><th>After</th></tr></thead><tbody>
    @forelse($logs as $l)<tr><td>{{ $l->created_at->format('H:i') }}</td><td>{{ $vehicles->firstWhere('id', $l->vehicle_id)?->plate }}</td><td>{{ $l->stop_name }}</td><td>+{{ $l->boarded }}</td><td>-{{ $l->alighted }}</td><td>{{ $l->occupancy_after }}</td></tr>
    @empty<tr><td colspan="6" class="muted">No boardings logged.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
