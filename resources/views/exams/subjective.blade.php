@extends('layouts.app')
@section('title', 'Short-Answer & Essay Grader')
@section('header', 'F26 · Deterministic Short-Answer, Essay & Code Grader')
@section('subheader', 'CSE470 compliant (no AI/LLM): score = (0.50 × keyword coverage + 0.35 × cosine similarity + 0.15 × depth) × max points')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Graded Attempts</div>
        <div class="stat-v">{{ $attemptCount }}</div>
        <div class="stat-d">{{ $canGrade ? 'Campus-wide' : 'Your attempts' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Written / Code Scored</div>
        <div class="stat-v">{{ count($rows) }}</div>
        <div class="stat-d">Short-answer, essay, code</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Avg Keyword Match</div>
        <div class="stat-v">{{ number_format($avgKw, 1) }}%</div>
        <div class="stat-d">50% weight</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Avg Cosine Alignment</div>
        <div class="stat-v">{{ number_format($avgSim, 1) }}%</div>
        <div class="stat-d">35% weight</div>
    </div>
</div>

@if($emptyRubricCount > 0 && $canGrade)
<div class="card">
    <span class="badge b-warn">Rubric note</span>
    <span class="muted"> {{ $emptyRubricCount }} written/code question(s) in the bank have no rubric keywords configured (Engine defaults keyword coverage to 70%).</span>
</div>
@endif

<div class="card">
    <form method="GET" action="{{ route('exams.subjective') }}" class="form-grid">
        <div style="grid-column: span 2">
            <label>Filter by exam</label>
            <select name="exam" onchange="this.form.submit()">
                <option value="">All graded exams</option>
                @foreach($exams as $e)
                    <option value="{{ $e->id }}" {{ $exam && $exam->id === $e->id ? 'selected' : '' }}>{{ $e->title }} ({{ $e->course_code }})</option>
                @endforeach
            </select>
        </div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('exams.objective') }}">Objective Grader (F25)</a></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('exams.index') }}">Timed Exams (F23)</a></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Written &amp; Code Evaluation Log</div></div>
    <table>
        <thead><tr><th>Exam</th><th>Student</th><th>Type / Topic</th><th>Points</th><th>Keywords</th><th>Cosine</th><th>Feedback &amp; Concepts</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            @php
                $a = $row['attempt'];
                $it = $row['item'];
                $earned = (float) ($it['earned'] ?? 0);
                $max = (float) ($it['max_points'] ?? 0);
                $matched = (array) ($it['matched_keywords'] ?? []);
                $missing = (array) ($it['missing_keywords'] ?? []);
                $cls = $max > 0 && $earned >= 0.75 * $max ? 'b-ok' : ($earned >= 0.4 * $max ? 'b-warn' : 'b-bad');
            @endphp
            <tr>
                <td><strong>{{ $a->exam?->title ?? '—' }}</strong></td>
                <td>{{ $a->student?->name ?? '—' }}</td>
                <td>
                    <span class="badge b-info">{{ $it['question_type'] ?? '' }}</span>
                    <div class="muted">{{ $it['topic'] ?? '—' }}</div>
                </td>
                <td><span class="badge {{ $cls }}">{{ $earned }} / {{ $max }}</span></td>
                <td>{{ $it['keyword_coverage'] ?? 0 }}%</td>
                <td>{{ $it['semantic_similarity'] ?? 0 }}%</td>
                <td>
                    <div class="muted">{{ $it['feedback'] ?? '—' }}</div>
                    @if($matched)<div style="margin-top:4px;font-size:11px"><strong style="color:#4ade80">Matched:</strong> {{ implode(', ', $matched) }}</div>@endif
                    @if($missing)<div style="margin-top:2px;font-size:11px"><strong style="color:#fbbf24">Missing:</strong> {{ implode(', ', $missing) }}</div>@endif
                </td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('exams.result', $a) }}">Result</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No graded written or code answers found yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection