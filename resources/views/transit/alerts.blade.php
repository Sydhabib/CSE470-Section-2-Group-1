@extends('layouts.app')
@section('title', 'Transit alerts')
@section('header', 'F46 · Transit Route Delay & Emergency Alert System')
@section('subheader', 'Delay alerts push every ETA on that route back by their minutes; emergencies also go out as an urgent campus notice (F51)')
@section('content')
@if(auth()->user()->hasPermission('transit.manage'))
<div class="card">
    <form method="POST" action="{{ route('transit.alerts.store') }}" class="form-grid">@csrf
        <div><label>Type</label><select name="type"><option value="delay">Delay</option><option value="emergency">Emergency</option><option value="info">Info</option></select></div>
        <div><label>Route</label><select name="shuttle_route_id"><option value="">All</option>@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->code }}</option>@endforeach</select></div>
        <div><label>Vehicle</label><select name="vehicle_id"><option value="">-</option>@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->plate }}</option>@endforeach</select></div>
        <div><label>Delay (min)</label><input type="number" name="delay_minutes" value="10" min="0"></div>
        <div style="grid-column: span 2"><label>Message</label><input name="message" placeholder="Heavy traffic at Gulshan 2" required></div>
        <div><button class="btn btn-primary" style="width:100%">Publish alert</button></div>
    </form>
</div>
@endif
<div class="card">
    <table><thead><tr><th>When</th><th>Type</th><th>Route / vehicle</th><th>Message</th><th>Delay</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($alerts as $a)<tr><td>{{ $a->created_at->format('d M H:i') }}</td><td><span class="badge {{ $a->type==='emergency'?'b-bad':($a->type==='delay'?'b-warn':'b-info') }}">{{ $a->type }}</span></td><td>{{ $a->route?->code ?? 'all' }} {{ $a->vehicle?->plate }}</td><td>{{ $a->message }}</td><td>{{ $a->delay_minutes ?: '' }}</td>
    <td>{{ $a->is_active ? 'active' : 'resolved '.$a->resolved_at?->format('H:i') }}</td>
    <td>@if($a->is_active && auth()->user()->hasPermission('transit.manage'))<form method="POST" action="{{ route('transit.alerts.resolve', $a) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">Resolve</button></form>@endif</td></tr>
    @empty<tr><td colspan="7" class="muted">No alerts.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
