@extends('layouts.app')
@section('title', 'Consultations')
@section('header', 'F37 · Faculty & Advisor Consultation Scheduling Portal')
@section('subheader', 'Faculty publish slots with a seat limit; students book with a purpose; no overlapping bookings for a student')
@section('content')
@if(auth()->user()->hasPermission('consultation.host'))
<div class="card">
    <div class="card-header"><div class="card-title">Publish a consultation slot</div></div>
    <form method="POST" action="{{ route('consultations.store') }}" class="form-grid">@csrf
        <div><label>Date</label><input type="date" name="slot_date" value="{{ now()->addDay()->toDateString() }}"></div>
        <div><label>Start</label><input type="time" name="start_time" value="14:00"></div><div><label>End</label><input type="time" name="end_time" value="14:30"></div>
        <div><label>Location</label><input name="location" value="Faculty room 4F" required></div><div><label>Seats</label><input type="number" name="capacity" value="1" min="1" max="10"></div>
        <div><button class="btn btn-primary" style="width:100%">Publish</button></div>
    </form>
</div>
@endif
<div class="card">
    <div class="card-header"><div class="card-title">Upcoming slots</div></div>
    <table><thead><tr><th>Faculty</th><th>When</th><th>Where</th><th>Seats</th><th>Booked by</th><th></th></tr></thead><tbody>
    @forelse($slots as $s)
        <tr><td>{{ $s->faculty->name }}</td><td>{{ $s->slot_date->format('D d M') }} {{ $s->start_time }}-{{ $s->end_time }}</td><td>{{ $s->location }}</td><td>{{ $s->activeCount() }}/{{ $s->capacity }}</td>
        <td>@foreach($s->bookings as $b)<div>{{ $s->faculty_id === auth()->id() || $b->student_id === auth()->id() ? $b->student->name.': '.$b->purpose : 'booked' }} <span class="badge b-info">{{ $b->status }}</span>
            @if($s->faculty_id === auth()->id() && $b->status === 'booked')
                <form method="POST" action="{{ route('consultations.update', $b) }}" class="row-actions">@csrf @method('PATCH')<select name="status"><option value="attended">attended</option><option value="no_show">no show</option><option value="cancelled">cancel</option></select><input name="faculty_note" placeholder="note"><button class="btn btn-outline btn-sm">Save</button></form>
            @endif</div>@endforeach</td>
        <td>@if($s->faculty_id !== auth()->id() && $s->activeCount() < $s->capacity)
            <form method="POST" action="{{ route('consultations.book', $s) }}" class="row-actions">@csrf<input name="purpose" placeholder="Purpose" required><button class="btn btn-primary btn-sm">Book</button></form>@endif</td></tr>
    @empty<tr><td colspan="6" class="muted">No upcoming slots.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">My bookings</div></div>
    <table><tbody>@forelse($mine as $b)<tr><td>{{ $b->slot->faculty->name }}</td><td>{{ $b->slot->slot_date->format('d M') }} {{ $b->slot->start_time }}</td><td>{{ $b->purpose }}</td><td><span class="badge b-info">{{ $b->status }}</span> {{ $b->faculty_note }}</td>
    <td class="row-actions">@if($b->status==='booked')<form method="POST" action="{{ route('consultations.update', $b) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="btn btn-outline btn-sm">Cancel</button></form>@endif<a class="btn btn-outline btn-sm" href="{{ route('messages.show', ['consultation', $b->id]) }}">Chat</a></td></tr>
    @empty<tr><td class="muted">None.</td></tr>@endforelse</tbody></table>
</div>
@endsection
