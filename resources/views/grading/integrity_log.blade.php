@extends('layouts.app')
@section('title', 'Tab-Switch Detection')
@section('header', 'F28 · Anti-Cheating Signal & Tab-Switch Detection')
@section('subheader', 'Risk weights: tab hidden ×3 · paste ×2 · fullscreen exit ×2 · blur ×1 · copy ×1 (High ≥ 12, Medium ≥ 5)')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Attempts Monitored</div>
        <div class="stat-v">{{ count($rows) }}</div>
        <div class="stat-d">{{ $exam ? $exam->course_code : 'All exams' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">High-Risk Attempts</div>
        <div class="stat-v">{{ $highCount }}</div>
        <div class="stat-d">Risk score ≥ 12</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Medium-Risk Attempts</div>
        <div class="stat-v">{{ $mediumCount }}</div>
        <div class="stat-d">Risk score 5–11</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Total Tab Switches</div>
        <div class="stat-v">{{ $totalTabSwitches }}</div>
        <div class="stat-d"><a href="{{ route('grading.index', ['exam' => $exam?->id]) }}" style="color:#93c5fd">Override (F27)</a></div>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('grading.integrity_log') }}" class="form-grid">
        <div style="grid-column: span 2">
            <label>Filter by exam</label>
            <select name="exam" onchange="this.form.submit()">
                <option value="">All exams</option>
                @foreach($exams as $e)
                    <option value="{{ $e->id }}" {{ $exam && $exam->id === $e->id ? 'selected' : '' }}>{{ $e->title }} ({{ $e->course_code }})</option>
                @endforeach
            </select>
        </div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('grading.index', ['exam' => $exam?->id]) }}">Score Override (F27)</a></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('grading.similarity', ['exam' => $exam?->id]) }}">Similarity Check (F29)</a></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Integrity Risk Matrix (Highest Risk First)</div></div>
    <table>
        <thead><tr><th>Student</th><th>Exam</th><th>Tab Hidden</th><th>Blur</th><th>Copy</th><th>Paste</th><th>FS Exit</th><th>Reconnects</th><th>Risk</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            @php
                $a = $r['attempt'];
                $lvlCls = $r['level'] === 'High' ? 'b-bad' : ($r['level'] === 'Medium' ? 'b-warn' : 'b-ok');
            @endphp
            <tr>
                <td><strong>{{ $a->student?->name ?? '—' }}</strong><div class="muted">{{ $a->status }}</div></td>
                <td>{{ $a->exam?->title ?? '—' }}</td>
                <td><span class="badge {{ $r['tab'] >= 3 ? 'b-bad' : ($r['tab'] ? 'b-warn' : 'b-ok') }}">{{ $r['tab'] }}</span></td>
                <td>{{ $r['blur'] }}</td>
                <td>{{ $r['copy'] }}</td>
                <td>{{ $r['paste'] }}</td>
                <td>{{ $r['fs'] }}</td>
                <td>{{ $a->reconnect_count }}</td>
                <td><span class="badge {{ $lvlCls }}">{{ $r['risk'] }} ({{ $r['level'] }})</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('grading.integrity', $a) }}">Full report</a></td>
            </tr>
        @empty
            <tr><td colspan="10" class="muted">No exam attempts recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection