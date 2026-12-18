@extends('layouts.app')
@section('title', 'F6 · Room & Slot Availability Engine')
@section('header', 'F6 · Real-Time Facility & Slot Availability Engine')
@section('subheader', 'Query conflict-free rooms by date, time window, building, capacity, and equipment readiness')

@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Time-Window Slot Availability Query</div></div>
    <form method="GET" action="{{ route('rooms.index') }}" class="form-grid">
        <div><label>Target Date</label><input type="date" name="check_date" value="{{ $checkDate }}"></div>
        <div><label>Start Time</label><input type="time" name="check_start" value="{{ $checkStart }}"></div>
        <div><label>End Time</label><input type="time" name="check_end" value="{{ $checkEnd }}"></div>
        <div><label>Building</label><select name="building"><option value="">All Buildings</option>@foreach($buildings as $b)<option value="{{ $b }}" {{ request('building')===$b?'selected':'' }}>{{ $b }}</option>@endforeach</select></div>
        <div><label>Type</label><select name="room_type"><option value="">All Types</option><option value="classroom" {{ request('room_type')==='classroom'?'selected':'' }}>Classroom</option><option value="lab" {{ request('room_type')==='lab'?'selected':'' }}>Lab</option><option value="auditorium" {{ request('room_type')==='auditorium'?'selected':'' }}>Auditorium</option></select></div>
        <div><label>Min Seats</label><input type="number" name="min_capacity" value="{{ request('min_capacity') }}" placeholder="e.g. 40"></div>
        <div><label>Keyword / Equipment</label><input type="text" name="search" value="{{ request('search') }}" placeholder="UB20401, Projector..."></div>
        <div><button type="submit" class="btn btn-primary" style="width:100%;">Run Availability Check</button></div>
    </form>
</div>

@if(auth()->user()->isAdmin())
<div class="card">
    <div class="card-header"><div class="card-title">Register Campus Facility (Admin)</div></div>
    <form method="POST" action="{{ route('rooms.store') }}" class="form-grid">
        @csrf
        <div><label>Room Code</label><input type="text" name="room_code" placeholder="UB70502" required></div>
        <div><label>Building</label><input type="text" name="building" placeholder="Building 7" required></div>
        <div><label>Facility Type</label><select name="room_type"><option value="classroom">Classroom</option><option value="lab">Lab</option><option value="auditorium">Auditorium</option></select></div>
        <div><label>Seat Capacity</label><input type="number" name="capacity" min="1" placeholder="45" required></div>
        <div><label>Equipment Summary</label><input type="text" name="equipment_summary" placeholder="Smart Board, 40 PCs, AC"></div>
        <div><button type="submit" class="btn btn-primary" style="width:100%;">Add Facility</button></div>
    </form>
</div>
@endif

<div class="card">
    <div class="card-header">
        <div class="card-title">Facility Directory ({{ $rooms->count() }} spaces)</div>
        @if($hasWindow)<span class="badge b-info">Checked for {{ $checkDate }} ({{ $checkStart }}–{{ $checkEnd }})</span>@endif
    </div>
    <table>
        <thead><tr><th>Room & Building</th><th>Type</th><th>Capacity & Equipment</th><th>Bookings on {{ $checkDate }}</th><th>Slot Status</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($rooms as $room)
            <tr>
                <td><strong>{{ $room->room_code }}</strong><div style="font-size:12px;color:#64748b;">{{ $room->building }}</div></td>
                <td style="text-transform:capitalize;">{{ $room->room_type }}</td>
                <td><strong>{{ $room->capacity }} seats</strong><div style="font-size:12px;color:#64748b;">{{ $room->equipment_summary ?? 'Standard lecture setup' }}</div></td>
                <td>
                    @forelse($room->bookings as $bk)
                        <div style="font-size:12px;">{{ substr($bk->start_time,0,5) }}–{{ substr($bk->end_time,0,5) }} · {{ $bk->course_or_event }}</div>
                    @empty
                        <span style="font-size:12px;color:#64748b;">No confirmed slots</span>
                    @endforelse
                </td>
                <td>
                    @if(!$room->is_active)<span class="badge b-bad">Offline</span>
                    @elseif($room->slot_available)<span class="badge b-ok">Available</span>
                    @else<span class="badge b-warn">Occupied</span>@endif
                </td>
                <td>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        @if($room->is_active)
                            <a href="{{ route('bookings.index', ['room_id'=>$room->id]) }}" class="btn btn-outline btn-sm">Reserve</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('rooms.toggle', $room) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">{{ $room->is_active?'Close':'Activate' }}</button></form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" style="color:#64748b;">No facilities match your filter criteria.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
