@extends('layouts.app')
@section('title', 'Rule-Based Exam Builder')
@section('header', 'F22 · Rule-Based Exam Builder')
@section('subheader', 'Select difficulty quotas and learning outcomes from the question bank with per-student shuffling')
@section('content')
@php
    $defaultCourse = $pool->sortByDesc(fn ($rows) => $rows->sum('c'))->keys()->first() ?? $courses->first();
    $publishedCount = $exams->where('is_published', true)->count();
@endphp
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Published Exams</div>
        <div class="stat-v">{{ $publishedCount }}</div>
        <div class="stat-d">{{ $exams->count() }} total built</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Question Bank</div>
        <div class="stat-v">{{ $totalQuestions }}</div>
        <div class="stat-d">Across {{ $courses->count() }} course(s)</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Total Attempts</div>
        <div class="stat-v">{{ $totalAttempts }}</div>
        <div class="stat-d">All exams combined</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Quick Links</div>
        <div class="stat-v"><a href="{{ route('questions.index') }}" style="color:#93c5fd;font-size:16px">Question Bank (F21)</a></div>
        <div class="stat-d"><a href="{{ route('exams.index') }}" style="color:#93c5fd">F23 Timed Exams</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Build New Exam from Rules</div>
        <a class="btn btn-outline btn-sm" href="{{ route('questions.index') }}">Manage Bank (F21)</a>
    </div>
    @if($courses->isEmpty())
        <p class="muted">Add questions to the bank first before building an exam.</p>
    @else
        <form method="POST" action="{{ route('exams.build') }}" class="form-grid">@csrf
            <div style="grid-column: span 2"><label>Title</label><input name="title" value="{{ old('title', $defaultCourse . ' Quiz') }}" required></div>
            <div><label>Course</label><select name="course_code">@foreach($courses as $c)<option value="{{ $c }}" {{ old('course_code', $defaultCourse) === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select></div>
            <div><label>Duration (min)</label><input type="number" name="duration_minutes" value="{{ old('duration_minutes', 20) }}" min="1" max="300"></div>
            <div><label>Easy</label><input type="number" name="easy" value="{{ old('easy', 2) }}" min="0"></div>
            <div><label>Medium</label><input type="number" name="medium" value="{{ old('medium', 2) }}" min="0"></div>
            <div><label>Hard</label><input type="number" name="hard" value="{{ old('hard', 1) }}" min="0"></div>
            <div><label>Only these LOs (optional)</label><input name="learning_outcomes" value="{{ old('learning_outcomes') }}" placeholder="LO1, LO2"></div>
            <div><label>Total (if all quotas = 0)</label><input type="number" name="total_questions" value="{{ old('total_questions') }}" min="1" placeholder="optional"></div>
            <div>
                <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto" name="shuffle_questions" value="1" checked> Shuffle questions</label>
                <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto" name="shuffle_options" value="1" checked> Shuffle options</label>
            </div>
            <div><button class="btn btn-primary" style="width:100%">Build Exam</button></div>
        </form>
        <p class="muted section-gap">
            Pool:
            @foreach($pool as $c => $rows)
                <strong>{{ $c }}</strong> ({{ $rows->map(fn($r) => $r->difficulty . ' ' . $r->c)->join(', ') }}) &nbsp;
            @endforeach
        </p>
    @endif
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Existing Rule-Built Exams</div></div>
    <table>
        <thead><tr><th>Exam</th><th>Course</th><th>Rules</th><th>Shuffle</th><th>Questions</th><th>Duration</th><th>Attempts</th><th></th></tr></thead>
        <tbody>
        @forelse($exams as $e)
            @php
                $r = $e->rules ?? [];
                $quotas = array_filter($r['difficulty_quotas'] ?? [], fn ($n) => (int) $n > 0);
                $los = array_filter($r['learning_outcomes'] ?? []);
            @endphp
            <tr>
                <td>
                    <strong>{{ $e->title }}</strong>
                    @if(!$e->is_published)<div class="muted">Draft (unpublished)</div>@endif
                </td>
                <td class="mono">{{ $e->course_code }}</td>
                <td>
                    @if($quotas)
                        <div class="row-actions" style="flex-wrap:wrap;gap:4px">
                            @foreach($quotas as $diff => $count)
                                <span class="badge {{ $diff === 'easy' ? 'b-ok' : ($diff === 'medium' ? 'b-warn' : 'b-bad') }}">{{ ucfirst($diff) }}: {{ $count }}</span>
                            @endforeach
                        </div>
                    @elseif(!empty($r['total_questions']))
                        <span class="badge b-info">Random: {{ $r['total_questions'] }}</span>
                    @else
                        <span class="muted">Full pool</span>
                    @endif
                    @if($los)
                        <div class="muted mono" style="margin-top:3px">LO: {{ implode(', ', $los) }}</div>
                    @endif
                </td>
                <td>
                    @if($e->shuffle_questions)<span class="badge b-ok">Q</span>@endif
                    @if($e->shuffle_options)<span class="badge b-info">Opt</span>@endif
                    @if(!$e->shuffle_questions && !$e->shuffle_options)<span class="muted">Off</span>@endif
                </td>
                <td>{{ count($e->question_ids ?? []) }}</td>
                <td>{{ $e->duration_minutes }} min</td>
                <td>{{ $e->attempts_count }}</td>
                <td>
                    @if(auth()->user()->hasPermission('exams.grade'))
                        <a class="btn btn-outline btn-sm" href="{{ route('grading.index', ['exam' => $e->id]) }}">Grade</a>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No exams built yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection