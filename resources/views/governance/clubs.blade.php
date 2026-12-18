@extends('layouts.app')
@section('title', 'Club proposals')
@section('header', 'F53 · Event & Student Club Proposal Approval Workflow')
@section('subheader', 'submitted → advisor approves → admin approves (room reserved automatically, conflict-checked); rejected or sent back for revision at either stage')
@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">New proposal</div></div>
    <form method="POST" action="{{ route('clubs.store') }}" class="form-grid">@csrf
        <div><label>Club</label><input name="club_name" value="{{ old('club_name','BRACU Computer Club') }}" required></div><div><label>Event</label><input name="event_title" value="{{ old('event_title') }}" required></div>
        <div><label>Date</label><input type="date" name="event_date" value="{{ old('event_date', now()->addDays(10)->toDateString()) }}"></div>
        <div><label>Start</label><input type="time" name="start_time" value="14:00"></div><div><label>End</label><input type="time" name="end_time" value="16:00"></div>
        <div><label>Room</label><select name="room_id"><option value="">No room</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->room_code }} ({{ $r->capacity }})</option>@endforeach</select></div>
        <div><label>Attendees</label><input type="number" name="expected_attendees" value="40"></div><div><label>Budget (BDT)</label><input type="number" name="budget" value="5000"></div>
        <div style="grid-column:1/-1"><label>Description (20+ chars)</label><textarea name="description" required>{{ old('description') }}</textarea></div>
        <div><button class="btn btn-primary" style="width:100%">Submit</button></div>
    </form>
</div>
@foreach($proposals as $p)
<div class="card">
    <div class="card-header"><div class="card-title">{{ $p->club_name }}: {{ $p->event_title }}</div><span class="badge {{ $p->status==='approved'?'b-ok':($p->status==='rejected'?'b-bad':'b-warn') }}">{{ str_replace('_',' ',$p->status) }}</span></div>
    <p class="muted">{{ $p->proposer->name }} · {{ $p->event_date->format('D d M Y') }} {{ $p->start_time }}-{{ $p->end_time }} · {{ $p->room?->room_code ?? 'no room' }} · {{ $p->expected_attendees }} people · budget {{ $p->budget }}</p>
    <p class="section-gap">{{ $p->description }}</p>
    @if($p->reviews->isNotEmpty())<table class="section-gap"><tbody>@foreach($p->reviews as $rv)<tr><td>{{ $rv->stage }}</td><td>{{ $rv->reviewer->name }}</td><td>{{ $rv->decision }}</td><td>{{ $rv->comment }}</td><td class="muted">{{ $rv->created_at->format('d M H:i') }}</td></tr>@endforeach</tbody></table>@endif
    @if(($p->status === 'submitted' && auth()->user()->hasPermission('clubs.advise')) || ($p->status === 'advisor_approved' && auth()->user()->isAdmin()))
        <form method="POST" action="{{ route('clubs.review', $p) }}" class="row-actions section-gap">@csrf @method('PATCH')
            <select name="decision"><option value="approve">Approve</option><option value="revision">Send back for revision</option><option value="reject">Reject</option></select>
            <input name="comment" placeholder="Comment"><button class="btn btn-primary btn-sm">Review as {{ $p->status === 'submitted' ? 'advisor' : 'admin' }}</button></form>
    @endif
    @if($p->status === 'revision' && $p->proposer_id === auth()->id())
        <form method="POST" action="{{ route('clubs.resubmit', $p) }}" class="section-gap">@csrf @method('PATCH')<textarea name="description">{{ $p->description }}</textarea><button class="btn btn-primary btn-sm section-gap">Resubmit</button></form>
    @endif
</div>
@endforeach
@endsection
