@extends('layouts.app')
@section('title', 'Session Resume Recovery')
@section('header', 'F24 · Session Resume & Connectivity Recovery')
@section('subheader', $canGrade ? 'Campus-wide view of active auto-saved sessions and reconnect logs' : 'Pick up where you left off — auto-saved answers and remaining timer stay synced')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">In-Progress Sessions</div>
        <div class="stat-v">{{ $active->count() }}</div>
        <div class="stat-d">Can resume if time remains</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Resumed Attempts</div>
        <div class="stat-v">{{ $history->count() }}</div>
        <div class="stat-d">With 1+ reconnects</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Total Reconnects</div>
        <div class="stat-v">{{ $totalReconnects }}</div>
        <div class="stat-d">Logged in exam_events</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Saved Answers (Active)</div>
        <div class="stat-v">{{ $totalSavedAnswers }}</div>
        <div class="stat-d"><a href="{{ route('exams.index') }}" style="color:#93c5fd">F23 Timed Exams</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Active Sessions Ready to Resume</div></div>
    <table>
        <thead><tr><th>Exam</th><th>Student</th><th>Saved Progress</th><th>Last Saved</th><th>Time Left</th><th>Reconnects</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($active as $row)
            @php $a = $row['attempt']; @endphp
            <tr>
                <td><strong>{{ $a->exam?->title ?? '—' }}</strong><div class="muted mono">{{ $a->exam?->course_code ?? '' }}</div></td>
                <td>{{ $a->student?->name ?? '—' }}</td>
                <td><span class="badge b-info">{{ $row['saved_count'] }}/{{ $row['total_count'] }} saved</span></td>
                <td>{{ $a->last_saved_at?->format('d M, H:i:s') ?? '—' }}</td>
                <td><span class="badge {{ $row['remaining_sec'] > 0 ? 'b-warn' : 'b-bad' }}">{{ $row['remaining_label'] }}</span></td>
                <td>{{ $a->reconnect_count }}</td>
                <td>
                    @if($a->student_id === auth()->id() && auth()->user()->hasPermission('exams.take'))
                        <a class="btn btn-primary btn-sm" href="{{ route('exams.take', $a->exam) }}">Resume Exam</a>
                    @elseif($canGrade)
                        <a class="btn btn-outline btn-sm" href="{{ route('grading.integrity', $a) }}">Signals</a>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No active exam sessions waiting to be resumed.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Reconnect & Recovery History</div></div>
    <table>
        <thead><tr><th>Exam</th><th>Student</th><th>Status</th><th>Reconnects</th><th>Last Saved</th><th></th></tr></thead>
        <tbody>
        @forelse($history as $a)
            <tr>
                <td>{{ $a->exam?->title ?? '—' }}</td>
                <td>{{ $a->student?->name ?? '—' }}</td>
                <td><span class="badge {{ $a->status === 'graded' ? 'b-ok' : 'b-warn' }}">{{ $a->status }}</span></td>
                <td>{{ $a->reconnect_count }}</td>
                <td>{{ $a->last_saved_at?->format('d M, H:i:s') ?? '—' }}</td>
                <td>
                    @if($a->status === 'graded')
                        <a class="btn btn-outline btn-sm" href="{{ route('exams.result', $a) }}">Result</a>
                    @endif
                    @if($canGrade)
                        <a class="btn btn-outline btn-sm" href="{{ route('grading.integrity', $a) }}">Events</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No reconnect events recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection