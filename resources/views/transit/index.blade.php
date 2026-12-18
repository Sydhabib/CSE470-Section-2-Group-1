@extends('layouts.app')
@section('title', 'Shuttle routes')
@section('header', 'F41 · Live Campus Shuttle Route & Timetable Directory')
@section('subheader', 'Every route with its stops, minutes from the first stop, weekly departures and the next departure (delays included)')
@section('content')
@foreach($alerts as $a)<div class="alert {{ $a->type==='emergency'?'alert-bad':'alert-ok' }}"><b>{{ strtoupper($a->type) }}</b> {{ $a->route?->code }}: {{ $a->message }} {{ $a->delay_minutes ? '(+'.$a->delay_minutes.' min)' : '' }}</div>@endforeach
<div class="grid-2">
@foreach($routes as $r)
    <div class="card">
        <div class="card-header"><div class="card-title"><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:{{ $r->color }}"></span> {{ $r->code }} · {{ $r->name }}</div>
            <span class="badge {{ $r->is_active ? 'b-ok' : 'b-bad' }}">{{ $r->is_active ? 'running' : 'off' }}</span></div>
        <p class="muted">Departures: {{ $r->departures->pluck('departure_time')->join(', ') }} ({{ $r->departures->first()?->days }}) · avg {{ $r->avg_speed_kmh }} km/h · {{ $r->vehicles->count() }} vehicle(s)</p>
        <table class="section-gap"><thead><tr><th>#</th><th>Stop</th><th>+min</th><th>Next bus</th></tr></thead><tbody>
        @foreach($r->stops as $s)
            @php $nx = $r->next ? collect($r->next['stops'])->firstWhere('stop', $s->name) : null; @endphp
            <tr><td>{{ $s->seq }}</td><td>{{ $s->name }}</td><td>{{ $s->minutes_from_start }}</td><td>{{ $nx['at'] ?? '-' }}</td></tr>
        @endforeach
        </tbody></table>
        <div class="row-actions section-gap"><a class="btn btn-outline btn-sm" href="{{ route('transit.eta', ['route' => $r->id]) }}">Live ETA (F44)</a><a class="btn btn-outline btn-sm" href="{{ route('transit.map') }}">Map (F42)</a></div>
    </div>
@endforeach
</div>
@if(auth()->user()->hasPermission('transit.manage'))
<div class="card">
    <div class="card-header"><div class="card-title">Add a route</div></div>
    <form method="POST" action="{{ route('transit.routes.store') }}" class="form-grid">@csrf
        <div><label>Code</label><input name="code" placeholder="R3" required></div><div><label>Name</label><input name="name" required></div>
        <div><label>Colour</label><input type="color" name="color" value="#16a34a"></div><div><label>Avg speed km/h</label><input type="number" name="avg_speed_kmh" value="20"></div>
        <div style="grid-column: span 2"><label>Stops, one per line: Name, lat, lng, minutes from start</label><textarea name="stops" placeholder="Merul Badda Campus, 23.7731, 90.4253, 0"></textarea></div>
        <div style="grid-column: span 2"><label>Departures (comma separated HH:MM)</label><input name="departures" placeholder="07:30, 12:30, 17:15"></div>
        <div><button class="btn btn-primary" style="width:100%">Create route</button></div>
    </form>
</div>
@endif
@endsection
