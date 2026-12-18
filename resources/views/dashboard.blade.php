@extends('layouts.app')
@section('title', 'Campus Pulse & Updates')
@section('header', 'Campus Pulse & Operational Updates')
@section('subheader', 'Live system telemetry, personal reservations, and module readiness')

@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Operational Rooms</div>
        <div class="stat-v">{{ $metrics['active_rooms'] }} / {{ $metrics['total_rooms'] }}</div>
        <div class="stat-d">Active classrooms, labs & halls</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Today's Reservations</div>
        <div class="stat-v">{{ $metrics['today_bookings'] }}</div>
        <div class="stat-d">Confirmed conflict-free slots</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">My Upcoming Slots</div>
        <div class="stat-v">{{ $metrics['my_upcoming'] }}</div>
        <div class="stat-d">Scheduled under your account</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Governance Flags</div>
        <div class="stat-v">{{ $metrics['flagged_users'] }}</div>
        <div class="stat-d">Currently suspended accounts</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Today's Live Campus Room Schedule</div>
            <a href="{{ route('rooms.index') }}" class="btn btn-outline btn-sm">Check Slot Availability (F6)</a>
        </div>
        <table>
            <thead><tr><th>Room</th><th>Event / Course</th><th>Time</th><th>Booked By</th></tr></thead>
            <tbody>
            @forelse($todayConfirmed as $b)
                <tr>
                    <td><strong>{{ $b->room->room_code }}</strong></td>
                    <td>{{ $b->course_or_event }}</td>
                    <td>{{ substr($b->start_time,0,5) }}–{{ substr($b->end_time,0,5) }}</td>
                    <td>{{ $b->user->name ?? 'User' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:#64748b;">No confirmed bookings for today yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">My Upcoming Reservations</div>
            <a href="{{ route('bookings.index') }}" class="btn btn-primary btn-sm">New Booking (F7)</a>
        </div>
        <table>
            <thead><tr><th>Date</th><th>Room</th><th>Purpose</th><th>Window</th></tr></thead>
            <tbody>
            @forelse($myUpcoming as $m)
                <tr>
                    <td>{{ $m->booking_date->format('M d, Y') }}</td>
                    <td><strong>{{ $m->room->room_code }}</strong></td>
                    <td>{{ $m->course_or_event }}</td>
                    <td>{{ substr($m->start_time,0,5) }}–{{ substr($m->end_time,0,5) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:#64748b;">You have no upcoming facility reservations.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
