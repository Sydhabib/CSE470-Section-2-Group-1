@extends('layouts.app')
@section('title', 'Maintenance')
@section('header', 'F40 · Campus Facility Damage & Maintenance Reporting Portal')
@section('subheader', 'Anyone can report. A critical report on a room takes it offline (no bookings) until resolved; a high/critical asset report pulls it from lending.')
@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Report a problem</div></div>
    <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="form-grid">@csrf
        <div><label>Room</label><select name="room_id"><option value="">-</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->room_code }}</option>@endforeach</select></div>
        <div><label>Asset</label><select name="asset_id"><option value="">-</option>@foreach($assets as $a)<option value="{{ $a->id }}">{{ $a->asset_tag }}</option>@endforeach</select></div>
        <div><label>Other location</label><input name="location_text" placeholder="Cafeteria 2F"></div>
        <div><label>Category</label><select name="category">@foreach(['electrical','plumbing','furniture','av_equipment','network','cleaning','other'] as $c)<option>{{ $c }}</option>@endforeach</select></div>
        <div><label>Severity</label><select name="severity"><option>low</option><option selected>medium</option><option>high</option><option>critical</option></select></div>
        <div><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
        <div style="grid-column:1/-1"><label>What is wrong?</label><textarea name="description" required minlength="10"></textarea></div>
        <div><button class="btn btn-primary" style="width:100%">Submit report</button></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Reports</div>
        <div class="row-actions">@foreach(['' => 'All', 'open' => 'Open', 'assigned' => 'Assigned', 'in_progress' => 'In progress', 'resolved' => 'Resolved'] as $k => $l)<a class="btn btn-outline btn-sm" href="?status={{ $k }}">{{ $l }}</a>@endforeach</div></div>
    <table><thead><tr><th>#</th><th>Where</th><th>Category</th><th>Severity</th><th>Description</th><th>Reporter</th><th>Status</th><th>Update</th></tr></thead><tbody>
    @forelse($reports as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->room?->room_code }} {{ $r->asset?->asset_tag }} {{ $r->location_text }}</td><td>{{ $r->category }}</td>
        <td><span class="badge {{ in_array($r->severity,['critical','high'])?'b-bad':($r->severity==='medium'?'b-warn':'b-info') }}">{{ $r->severity }}</span></td>
        <td>{{ $r->description }}@if($r->photo_path)<div><a href="{{ asset('storage/'.$r->photo_path) }}" target="_blank" style="color:#93c5fd">photo</a></div>@endif @if($r->resolution_note)<div class="muted">Fix: {{ $r->resolution_note }}</div>@endif</td>
        <td>{{ $r->reporter->name }}<div class="muted">{{ $r->created_at->diffForHumans() }}</div></td>
        <td><span class="badge {{ $r->status==='resolved'?'b-ok':'b-warn' }}">{{ $r->status }}</span>@if($r->assignee)<div class="muted">{{ $r->assignee->name }}</div>@endif</td>
        <td>@if(auth()->user()->hasPermission('maintenance.manage') && $r->status !== 'resolved')
            <form method="POST" action="{{ route('maintenance.update', $r) }}" class="row-actions">@csrf @method('PATCH')
                <select name="status"><option value="assigned">assigned</option><option value="in_progress">in progress</option><option value="resolved">resolved</option></select>
                <select name="assigned_to"><option value="">-</option>@foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                <input name="resolution_note" placeholder="note"><button class="btn btn-primary btn-sm">Save</button></form>@endif</td></tr>
    @empty<tr><td colspan="8" class="muted">No reports.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
