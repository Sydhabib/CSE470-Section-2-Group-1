@extends('layouts.app')
@section('title', 'Timetable Generator')
@section('header', 'F34 · Automatic Class & Exam Timetable Generator')
@section('subheader', 'Greedy solver: biggest sections first, smallest room that fits, no room clash, no faculty clash; labs go to lab rooms. Exams: one slot per course, same-faculty courses never share a slot, rooms in a slot must seat everyone.')
@section('content')
@php $canGen = auth()->user()->hasPermission('timetable.generate'); @endphp
@if($canGen)
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">Generate</div></div>
        <form method="POST" action="{{ route('timetable.generate') }}" class="row-actions">@csrf<input type="hidden" name="kind" value="class"><button class="btn btn-primary">Generate class timetable</button></form>
        <form method="POST" action="{{ route('timetable.generate') }}" class="form-grid section-gap">@csrf<input type="hidden" name="kind" value="exam">
            <div><label>Exams start</label><input type="date" name="start_date" value="{{ now()->addWeek()->toDateString() }}"></div>
            <div><label>Days</label><input type="number" name="days" value="6" min="1" max="20"></div>
            <div><button class="btn btn-primary" style="width:100%">Generate exam timetable</button></div>
        </form>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Add a course section</div></div>
        <form method="POST" action="{{ route('sections.store') }}" class="form-grid">@csrf
            <div><label>Course</label><input name="course_code" placeholder="CSE470" required></div><div><label>Section</label><input name="section" placeholder="02" required></div>
            <div><label>Title</label><input name="title" required></div><div><label>Faculty</label><input name="faculty_name" list="fac" required><datalist id="fac">@foreach($faculty as $f)<option>{{ $f->name }}</option>@endforeach</datalist></div>
            <div><label>Enrolled</label><input type="number" name="enrolled" value="35" required></div><div><label>Classes/week</label><select name="sessions_per_week"><option>2</option><option>1</option></select></div>
            <div><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto" name="needs_lab" value="1"> Lab</label></div>
            <div><button class="btn btn-outline" style="width:100%">Add</button></div>
        </form>
    </div>
</div>
@endif
<div class="card">
    <div class="card-header"><div class="card-title">Weekly class timetable</div></div>
    <div style="overflow-x:auto"><table style="font-size:12px"><thead><tr><th>Time</th>@foreach($days as $d)<th>{{ $d }}</th>@endforeach</tr></thead><tbody>
    @foreach($slots as [$st, $en])
        <tr><td class="muted">{{ $st }}-{{ $en }}</td>
        @foreach($days as $d)
            <td>@foreach($classes->where('day', $d)->where('start_time', $st) as $e)<div style="margin-bottom:4px"><b>{{ $e->section->label() }}</b> <span class="muted">{{ $e->room->room_code }} · {{ $e->section->faculty_name }}</span></div>@endforeach</td>
        @endforeach</tr>
    @endforeach
    </tbody></table></div>
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">Exam timetable</div></div>
        <table><thead><tr><th>Date</th><th>Time</th><th>Course</th><th>Room</th></tr></thead><tbody>
        @forelse($exams as $e)<tr><td>{{ $e->exam_date->format('D d M') }}</td><td>{{ $e->start_time }}-{{ $e->end_time }}</td><td>{{ $e->section->course_code }}</td><td>{{ $e->room->room_code }} ({{ $e->room->capacity }})</td></tr>@empty<tr><td colspan="4" class="muted">Not generated yet.</td></tr>@endforelse
        </tbody></table>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Course sections ({{ $sections->count() }})</div></div>
        <table><thead><tr><th>Section</th><th>Faculty</th><th>Enrolled</th><th>/wk</th><th></th></tr></thead><tbody>
        @foreach($sections as $s)<tr><td>{{ $s->label() }} <span class="muted">{{ $s->title }}</span> @if($s->needs_lab)<span class="badge b-info">lab</span>@endif</td><td>{{ $s->faculty_name }}</td><td>{{ $s->enrolled }}</td><td>{{ $s->sessions_per_week }}</td>
        <td>@if($canGen)<form method="POST" action="{{ route('sections.destroy', $s) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">×</button></form>@endif</td></tr>@endforeach
        </tbody></table>
    </div>
</div>
@endsection
