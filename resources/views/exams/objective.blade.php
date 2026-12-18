@extends('layouts.app')
@section('title', 'Objective Auto-Grading')
@section('header', 'F25 · Objective Auto-Grading & Partial Credit')
@section('subheader', 'Deterministic scoring: MCQ exact match · Multi-select partial credit = max(0, (correct − 0.5 × wrong) / expected)')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Graded Attempts</div>
        <div class="stat-v">{{ $attemptCount }}</div>
        <div class="stat-d">{{ $canGrade ? 'Campus-wide' : 'Your attempts' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Items Scored</div>
        <div class="stat-v">{{ count($rows) }}</div>
        <div class="stat-d">MCQ &amp; Multi-Select</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Avg Objective Score</div>
        <div class="stat-v">{{ number_format($avgScorePct, 1) }}%</div>
        <div class="stat-d">Earned / max points</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Full-Credit Matches</div>
        <div class="stat-v">{{ $fullCreditCount }}</div>
        <div class="stat-d"><a href="{{ route('exams.subjective') }}" style="color:#93c5fd">Written Grader (F26)</a></div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('exams.objective') }}" class="form-grid">
        <div style="grid-column: span 2">
            <label>Filter by exam</label>
            <select name="exam" onchange="this.form.submit()">
                <option value="">All graded exams</option>
                @foreach($exams as $e)
                    <option value="{{ $e->id }}" {{ $exam && $exam->id === $e->id ? 'selected' : '' }}>{{ $e->title }} ({{ $e->course_code }})</option>
                @endforeach
            </select>
        </div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('exams.index') }}">Timed Exams (F23)</a></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('exams.subjective') }}">Written Grader (F26)</a></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Objective Question Breakdown</div></div>
    <table>
        <thead><tr><th>Exam</th><th>Student</th><th>Type</th><th>Topic / LO</th><th>Difficulty</th><th>Points</th><th>Evaluator Feedback</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            @php
                $a = $row['attempt'];
                $it = $row['item'];
                $earned = (float) ($it['earned'] ?? 0);
                $max = (float) ($it['max_points'] ?? 0);
                $cls = $max > 0 && $earned >= $max ? 'b-ok' : ($earned > 0 ? 'b-warn' : 'b-bad');
            @endphp
            <tr>
                <td><strong>{{ $a->exam?->title ?? '—' }}</strong></td>
                <td>{{ $a->student?->name ?? '—' }}</td>
                <td><span class="badge b-info">{{ $it['question_type'] ?? '' }}</span></td>
                <td>{{ $it['topic'] ?? '—' }}<div class="muted mono">{{ $it['learning_outcome'] ?? '' }}</div></td>
                <td>{{ $it['difficulty'] ?? '—' }}</td>
                <td><span class="badge {{ $cls }}">{{ $earned }} / {{ $max }}</span></td>
                <td class="muted">{{ $it['feedback'] ?? '—' }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('exams.result', $a) }}">Result</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No graded objective questions found yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection