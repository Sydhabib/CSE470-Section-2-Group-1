@extends('layouts.app')
@section('title', 'ETA')
@section('header', 'F44 · Stop-by-Stop Estimated Time of Arrival Engine')
@section('subheader', 'Live: road distance (straight line × 1.3) from the bus to each stop ÷ speed (GPS speed, or route average when slow) + 1 min per stop + active delay alerts. Without GPS: timetable + delay.')
@push('head')<meta http-equiv="refresh" content="20">@endpush
@section('content')
<div class="card"><form method="GET" class="row-actions"><label style="margin:0">Route</label><select name="route" onchange="this.form.submit()">@foreach($routes as $r)<option value="{{ $r->id }}" {{ $route && $route->id===$r->id?'selected':'' }}>{{ $r->code }} · {{ $r->name }}</option>@endforeach</select></form></div>
<div class="grid-2">
    @forelse($live as $item)
    <div class="card">
        <div class="card-header"><div class="card-title">Live: {{ $item['vehicle']->plate }}</div><span class="muted">GPS {{ $item['vehicle']->last_ping_at?->diffForHumans() }} · {{ $item['vehicle']->speed_kmh ?? 0 }} km/h</span></div>
        <table><thead><tr><th>Stop</th><th>Distance</th><th>In</th><th>At</th></tr></thead><tbody>
        @forelse($item['etas'] as $e)<tr><td>{{ $e['stop'] }}</td><td>{{ $e['km'] }} km</td><td><b>{{ $e['minutes'] }} min</b></td><td>{{ $e['at'] }}</td></tr>@empty<tr><td colspan="4" class="muted">At the last stop.</td></tr>@endforelse
        </tbody></table>
    </div>
    @empty
    <div class="card"><p class="muted">No vehicle on this route is sending GPS now.</p></div>
    @endforelse
    <div class="card">
        <div class="card-header"><div class="card-title">Timetable estimate</div></div>
        @if($schedule)
            <p class="muted">Next departure {{ $schedule['departure'] }}{{ $schedule['delay'] ? ', delayed +'.$schedule['delay'].' min' : '' }}</p>
            <table class="section-gap"><tbody>@foreach($schedule['stops'] as $s)<tr><td>{{ $s['stop'] }}</td><td>{{ $s['at'] }}</td></tr>@endforeach</tbody></table>
        @else<p class="muted">No more departures today.</p>@endif
    </div>
</div>
@endsection
