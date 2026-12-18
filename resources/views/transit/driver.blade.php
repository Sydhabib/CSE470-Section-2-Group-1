@extends('layouts.app')
@section('title', 'Driver console')
@section('header', 'Driver Console: GPS sharing (F42) and boarding counts (F43)')
@section('subheader', 'Keep this page open on the driver\'s phone. It sends the phone\'s GPS every 10 seconds.')
@section('content')
@php $vehicle = $shift?->vehicle; @endphp
<div class="card">
    @if($shift)
        <p>Today's shift: <b>{{ $shift->start_time }}-{{ $shift->end_time }}</b> · vehicle <b>{{ $vehicle->plate }}</b> · route {{ $vehicle->route?->code }}</p>
    @else
        <p class="muted">No shift right now. For testing you can pick a vehicle below.</p>
    @endif
    <div class="form-grid section-gap">
        <div><label>Vehicle</label><select id="veh">@foreach($vehicles as $v)<option value="{{ $v->id }}" {{ $vehicle && $vehicle->id===$v->id?'selected':'' }}>{{ $v->plate }} ({{ $v->route?->code }})</option>@endforeach</select></div>
        <div><button class="btn btn-primary" id="start" style="width:100%">Start sharing GPS</button></div>
        <div><button class="btn btn-outline" id="sim" style="width:100%">Simulate drive along route</button></div>
    </div>
    <p class="mono section-gap" id="status">Not sharing.</p>
</div>
@if($vehicle)
<div class="card">
    <div class="card-header"><div class="card-title">F43 · Boarding at a stop ({{ $vehicle->occupancy }}/{{ $vehicle->capacity }} on board)</div></div>
    <form method="POST" action="{{ route('transit.board', $vehicle) }}" class="form-grid">@csrf
        <div><label>Stop</label><select name="stop_name">@foreach($vehicle->route?->stops ?? [] as $s)<option>{{ $s->name }}</option>@endforeach</select></div>
        <div><label>Got off</label><input type="number" name="alighted" value="0" min="0"></div><div><label>Got on</label><input type="number" name="boarded" value="0" min="0"></div>
        <div><button class="btn btn-primary" style="width:100%">Save</button></div>
    </form>
</div>
@endif
@endsection
@push('scripts')
<script>
var csrf = '{{ csrf_token() }}', timer = null;
var stops = {!! json_encode($stopsJson) !!};
function send(lat, lng, speed) {
    var id = document.getElementById('veh').value;
    fetch('{{ url('/transit/vehicles') }}/' + id + '/ping', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
        body: JSON.stringify({lat: lat, lng: lng, speed_kmh: speed})}).then(r => r.json()).then(function (j) {
        document.getElementById('status').textContent = 'Sent ' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ' · ' + (j.speed || 0) + ' km/h · next: ' + (j.etas && j.etas[0] ? j.etas[0].stop + ' in ' + j.etas[0].minutes + ' min' : '-');
    });
}
document.getElementById('start').onclick = function () {
    if (!navigator.geolocation) { alert('No GPS on this device'); return; }
    clearInterval(timer);
    var go = function () { navigator.geolocation.getCurrentPosition(function (p) { send(p.coords.latitude, p.coords.longitude, p.coords.speed !== null ? p.coords.speed * 3.6 : null); }, function (e) { document.getElementById('status').textContent = 'GPS error: ' + e.message; }, {enableHighAccuracy: true}); };
    go(); timer = setInterval(go, 10000);
};
// demo without a phone: moves the vehicle along its route stops in small steps
document.getElementById('sim').onclick = function () {
    clearInterval(timer);
    var pts = stops[document.getElementById('veh').value] || []; if (pts.length < 2) { alert('This vehicle has no route'); return; }
    var path = []; for (var i = 0; i < pts.length - 1; i++) for (var k = 0; k < 8; k++) path.push([pts[i][0] + (pts[i+1][0] - pts[i][0]) * k / 8, pts[i][1] + (pts[i+1][1] - pts[i][1]) * k / 8]);
    path.push(pts[pts.length - 1]); var n = 0;
    timer = setInterval(function () { if (n >= path.length) { clearInterval(timer); return; } send(path[n][0], path[n][1], 24); n++; }, 3000);
};
</script>
@endpush
