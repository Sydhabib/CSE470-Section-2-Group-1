@extends('layouts.app')
@section('title', 'Timed Exams')
@section('header', 'F23 · Timed Online Assessment Engine & Auto-Save')
@section('subheader', 'Published exams with server-verified countdown and continuous answer auto-save queue')
@section('content')
<div class="card">
    <div class="row-actions" style="flex-wrap:wrap;gap:8px">
        @if(auth()->user()->hasPermission('exams.manage'))
            <a class="btn btn-outline btn-sm" href="{{ route('questions.index') }}">Question Bank (F21)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('exams.builder') }}">Exam Builder (F22)</a>
        @endif
        <a class="btn btn-outline btn-sm" href="{{ route('exams.resume') }}">Session Resume (F24)</a>
        <a class="btn btn-outline btn-sm" href="{{ route('exams.objective') }}">Objective Grading (F25)</a>
        <a class="btn btn-outline btn-sm" href="{{ route('exams.subjective') }}">Written Grader (F26)</a>
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Published Exams</div></div>
    <table><thead><tr><th>Exam</th><th>Course</th><th>Questions</th><th>Duration</th><th>Attempts</th><th>You</th></tr></thead><tbody>
    @forelse($exams as $e)
        @php
            $a = $mine->get($e->id);
            $r = $e->rules ?? [];
            $quotas = array_filter($r['difficulty_quotas'] ?? [], fn ($n) => (int) $n > 0);
            $los = array_filter($r['learning_outcomes'] ?? []);
            $parts = [];
            foreach ($quotas as $diff => $count) {
                $parts[] = ucfirst($diff) . ': ' . $count;
            }
            $ruleLabel = $parts ? implode(' · ', $parts) : (!empty($r['total_questions']) ? 'Random ' . $r['total_questions'] : 'Full pool');
            if ($los) {
                $ruleLabel .= ' · LO: ' . implode(', ', $los);
            }
        @endphp
        <tr><td><strong>{{ $e->title }}</strong><div class="muted">{{ $ruleLabel }}</div></td><td>{{ $e->course_code }}</td><td>{{ count($e->question_ids) }}</td><td>{{ $e->duration_minutes }} min</td><td>{{ $e->attempts_count }}</td>
        <td>
            @if($a && $a->status === 'graded')<a class="btn btn-outline btn-sm" href="{{ route('exams.result', $a) }}">Result {{ $a->final_score }}/{{ $a->max_score }}</a>
            @elseif($a)<a class="btn btn-primary btn-sm" href="{{ route('exams.take', $e) }}">Resume (F24)</a>
            @elseif(auth()->user()->hasPermission('exams.take'))<a class="btn btn-primary btn-sm" href="{{ route('exams.take', $e) }}" onclick="return confirm('Start the timer now?')">Start</a>
            @else<span class="muted">-</span>@endif
            @if(auth()->user()->hasPermission('exams.grade'))<a class="btn btn-outline btn-sm" href="{{ route('grading.index', ['exam' => $e->id]) }}">Grade</a>@endif
        </td></tr>
    @empty<tr><td colspan="6" class="muted">No exams yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection