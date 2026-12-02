@extends('layouts.app')

@section('content')
<h3 class="mb-3">Campus Room, Lab &amp; Auditorium Directory (F6)</h3>

{{-- Search & Filter Form --}}
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('rooms.index') }}" class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Room code or building..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="building" class="form-select">
                    <option value="">All Buildings</option>
                    @foreach($buildings as $b)
                        <option value="{{ $b }}" @selected(request('building') === $b)>{{ $b }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="room_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="classroom" @selected(request('room_type') === 'classroom')>Classroom</option>
                    <option value="lab" @selected(request('room_type') === 'lab')>Lab</option>
                    <option value="auditorium" @selected(request('room_type') === 'auditorium')>Auditorium</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="min_capacity" class="form-control" placeholder="Min seats" value="{{ request('min_capacity') }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
                <a href="{{ route('rooms.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Admin-Only Add Room Form --}}
@if(auth()->user()->isAdmin())
<div class="card shadow-sm mb-4 border-primary">
    <div class="card-header bg-primary text-white fw-bold">Add New Campus Room / Lab (Admin)</div>
    <div class="card-body">
        <form method="POST" action="{{ route('rooms.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2">
                <input type="text" name="room_code" class="form-control" placeholder="e.g. 10A-05C" required>
            </div>
            <div class="col-md-4">
                <input type="text" name="building" class="form-control" placeholder="Building Name" required>
            </div>
            <div class="col-md-2">
                <select name="room_type" class="form-select" required>
                    <option value="classroom">Classroom</option>
                    <option value="lab">Lab</option>
                    <option value="auditorium">Auditorium</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="capacity" class="form-control" placeholder="Capacity" min="1" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100">Add Room</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Rooms Table --}}
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Room Code</th>
                    <th>Building</th>
                    <th>Type</th>
                    <th>Capacity</th>
                    <th>Operational Status</th>
                    <th>Today's Bookings</th>
                    @if(auth()->user()->isAdmin())
                        <th>Admin Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($rooms as $room)
                <tr>
                    <td class="fw-bold">{{ $room->room_code }}</td>
                    <td>{{ $room->building }}</td>
                    <td><span class="badge bg-info text-dark text-uppercase">{{ $room->room_type }}</span></td>
                    <td>{{ $room->capacity }} seats</td>
                    <td>
                        @if($room->is_active)
                            <span class="badge bg-success">Available / Active</span>
                        @else
                            <span class="badge bg-secondary">Closed / Maintenance</span>
                        @endif
                    </td>
                    <td>
                        @if($room->bookings->isEmpty())
                            <span class="text-muted small">No bookings today</span>
                        @else
                            @foreach($room->bookings as $booking)
                                <div class="small">{{ $booking->start_time }}–{{ $booking->end_time }} ({{ $booking->course_or_event }})</div>
                            @endforeach
                        @endif
                    </td>
                    @if(auth()->user()->isAdmin())
                    <td class="d-flex gap-1">
                        <form method="POST" action="{{ route('rooms.toggle', $room) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-warning" type="submit">
                                {{ $room->is_active ? 'Close' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Delete this room?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No rooms match your filter criteria.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
