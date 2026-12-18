@extends('layouts.app')
@section('title', 'QR Attendance')
@section('header', 'F36 · QR-Code Based Attendance & Entrance Verification')
@section('subheader', 'The QR on the projector changes every 30 seconds, so a forwarded photo stops working. Entrance mode checks a person\'s own signed ID QR.')
@section('content')
<div class="grid-2">
    @if(auth()->user()->hasPermission('attendance.run'))
    <div class="card">
        <div class="card-header"><div class="card-title">Open an attendance session</div></div>
        <form method="POST" action="{{ route('attendance.store') }}" class="form-grid">@csrf
            <div style="grid-column: span 2"><label>Title</label><input name="title" value="CSE470 lecture {{ now()->format('d M') }}" required></div>
            <div><label>Mode</label><select name="kind"><option value="class">Class attendance (rotating QR)</option><option value="entrance">Entrance gate (scan ID QR)</option></select></div>
            <div><label>Course section</label><select name="course_section_id"><option value="">None</option>@foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->label() }}</option>@endforeach</select></div>
            <div><label>Room</label><select name="room_id"><option value="">None</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->room_code }}</option>@endforeach</select></div>
            <div><label>Open for (min)</label><input type="number" name="minutes" value="15" min="1"></div>
            <div><button class="btn btn-primary" style="width:100%">Open</button></div>
        </form>
    </div>
    @endif
    <div class="card">
        <div class="card-header"><div class="card-title">For students</div></div>
        <p>Scan the code on the projector with your phone camera while logged in. Your entrance ID QR is on <a href="{{ route('attendance.myid') }}" style="color:#93c5fd">My ID</a>.</p>
        @if($myRecords->isNotEmpty())
            <table class="section-gap"><tbody>@foreach($myRecords as $r)<tr><td>{{ $r->session->title }}</td><td>{{ $r->created_at->format('d M H:i') }}</td><td>{{ $r->method }}</td></tr>@endforeach</tbody></table>
        @endif
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Sessions</div></div>
    <table><thead><tr><th>Title</th><th>Mode</th><th>Section / room</th><th>Present</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($sessions as $s)
        <tr><td>{{ $s->title }}</td><td>{{ $s->kind }}</td><td>{{ $s->section?->label() }} {{ $s->room?->room_code }}</td><td>{{ $s->records_count }}{{ $s->section ? ' / '.$s->section->enrolled : '' }}</td>
        <td><span class="badge {{ $s->isOpen() ? 'b-ok' : 'b-info' }}">{{ $s->isOpen() ? 'open until '.$s->expires_at->format('H:i') : 'closed' }}</span></td>
        <td>@if(auth()->user()->hasPermission('attendance.run'))<a class="btn btn-outline btn-sm" href="{{ route('attendance.show', $s) }}">Open</a>@endif</td></tr>
    @empty<tr><td colspan="6" class="muted">No sessions yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
