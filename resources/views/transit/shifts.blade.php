@extends('layouts.app')
@section('title', 'Driver shifts')
@section('header', 'F45 · Driver Shift Assignment & Fleet Duty Scheduler')
@section('subheader', 'A driver or a vehicle cannot be in two overlapping shifts; a driver works at most 10 hours a day')
@section('content')
<div class="card">
    <form method="GET" class="row-actions"><label style="margin:0">Date</label><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"></form>
    <form method="POST" action="{{ route('transit.shifts.store') }}" class="form-grid section-gap">@csrf<input type="hidden" name="shift_date" value="{{ $date }}">
        <div><label>Driver</label><select name="driver_id">@foreach($drivers as $d)<option value="{{ $d->id }}">{{ $d->name }} ({{ $hours[$d->id] ?? 0 }} h)</option>@endforeach</select></div>
        <div><label>Vehicle</label><select name="vehicle_id">@foreach($vehicles as $v)<option value="{{ $v->id }}">{{ $v->plate }}</option>@endforeach</select></div>
        <div><label>Route</label><select name="shuttle_route_id"><option value="">-</option>@foreach($routes as $r)<option value="{{ $r->id }}">{{ $r->code }}</option>@endforeach</select></div>
        <div><label>Start</label><input type="time" name="start_time" value="07:00"></div><div><label>End</label><input type="time" name="end_time" value="12:00"></div>
        <div><button class="btn btn-primary" style="width:100%">Assign</button></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Duty roster {{ \Carbon\Carbon::parse($date)->format('D d M Y') }}</div></div>
    <table><thead><tr><th>Time</th><th>Driver</th><th>Vehicle</th><th>Route</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($shifts as $s)<tr><td>{{ $s->start_time }}-{{ $s->end_time }}</td><td>{{ $s->driver->name }}</td><td>{{ $s->vehicle->plate }}</td><td>{{ $s->route?->code }}</td><td><span class="badge {{ $s->status==='cancelled'?'b-bad':'b-ok' }}">{{ $s->status }}</span></td>
    <td>@if($s->status !== 'cancelled')<form method="POST" action="{{ route('transit.shifts.cancel', $s) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">Cancel</button></form>@endif</td></tr>
    @empty<tr><td colspan="6" class="muted">No shifts.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
