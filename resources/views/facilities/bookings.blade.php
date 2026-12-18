@extends('layouts.app')
@section('title', 'F7 · Conflict-Free Reservation Engine')
@section('header', 'F7 · Reservation & Time-Overlap Conflict Resolution Engine')
@section('subheader', 'Automated double-booking prevention and seat-capacity validation')

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Schedule a Room or Lab Slot</div></div>
    <form method="POST" action="{{ route('bookings.store') }}" class="form-grid">
        @csrf
        <div><label>Select Active Room</label><select name="room_id" required>@foreach($rooms as $r)<option value="{{ $r->id }}" {{ (string)old('room_id',$selectedRoomId)===(string)$r->id?'selected':'' }}>{{ $r->room_code }} ({{ $r->building }} · {{ $r->capacity }} seats)</option>@endforeach</select></div>
        <div><label>Course Code or Event</label><input type="text" name="course_or_event" value="{{ old('course_or_event') }}" placeholder="CSE470 Sprint Review" required></div>
        <div><label>Expected Attendees</label><input type="number" name="attendee_count" value="{{ old('attendee_count', 30) }}" min="1" required></div>
        <div><label>Date</label><input type="date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" required></div>
        <div><label>Start Time</label><input type="time" name="start_time" value="{{ old('start_time', '10:00') }}" required></div>
        <div><label>End Time</label><input type="time" name="end_time" value="{{ old('end_time', '11:30') }}" required></div>
        <div><label>Notes (Optional)</label><input type="text" name="notes" value="{{ old('notes') }}" placeholder="Lab equipment needed"></div>
        <div><button type="submit" class="btn btn-primary" style="width:100%;">Verify & Confirm Slot</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Reservation Ledger & Conflict Audit Log</div></div>
    <table>
        <thead><tr><th>Date</th><th>Room</th><th>Course / Event</th><th>Window</th><th>Headcount</th><th>Reserved By</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($bookings as $b)
            <tr>
                <td>{{ $b->booking_date->format('M d, Y') }}</td>
                <td><strong>{{ $b->room->room_code }}</strong></td>
                <td>{{ $b->course_or_event }}</td>
                <td>{{ substr($b->start_time,0,5) }}–{{ substr($b->end_time,0,5) }}</td>
                <td>{{ $b->attendee_count }} / {{ $b->room->capacity }}</td>
                <td>{{ $b->user->name ?? 'User' }}</td>
                <td><span class="badge {{ $b->status==='confirmed'?'b-ok':'b-bad' }}">{{ ucfirst($b->status) }}</span></td>
                <td>
                    @if($b->status==='confirmed' && (auth()->user()->isAdmin() || $b->booked_by===auth()->id()))
                        <form method="POST" action="{{ route('bookings.cancel', $b) }}">@csrf @method('PATCH')<button class="btn btn-danger btn-sm">Cancel</button></form>
                    @else
                        <span style="font-size:12px;color:#94a3b8;">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" style="color:#64748b;">No reservations recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
