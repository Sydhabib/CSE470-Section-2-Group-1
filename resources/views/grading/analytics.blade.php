@extends('layouts.app')
@section('title', 'Performance analytics')
@section('header', 'F30 · Automated Student Weakness & Performance Analytics')
@section('subheader', 'Percent earned per learning outcome, topic and difficulty across graded exams. Under 60% is a weakness.')
@section('content')
@if($students->isNotEmpty())
<div class="card"><form method="GET" class="form-grid">
    <div style="grid-column: span 2">
        <label>Student</label>
        <select name="student" onchange="this.form.submit()">
            @if(!$students->contains('id', $student->id))
                <option value="{{ $student->id }}" selected>{{ $student->name }} (no attempts)</option>
            @endif
            @foreach($students as $s)
                <option value="{{ $s->id }}" {{ $student->id === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div><button class="btn btn-primary" style="width:100%">Show</button></div></form></div>
@endif
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">{{ $student->name }}</div><div class="stat-v">{{ $report['overall'] }}%</div><div class="stat-d">overall across {{ $report['attempts']->count() }} exam(s)</div></div>
    @if($class)<div class="stat-box"><div class="stat-k">Class average</div><div class="stat-v">{{ $class['overall'] }}%</div></div>@endif
</div>
<div class="grid-3">
    @foreach(['learning_outcome' => 'By learning outcome', 'topic' => 'By topic', 'difficulty' => 'By difficulty'] as $g => $label)
    <div class="card"><div class="card-header"><div class="card-title">{{ $label }}</div></div>
        @forelse($report['groups'][$g] ?? [] as $k => $pct)
            <div style="margin-bottom:8px"><div class="row-actions" style="justify-content:space-between"><span>{{ $k }}</span><span>{{ $pct }}%@if($class && isset($class['groups'][$g][$k])) <span class="muted">(class {{ $class['groups'][$g][$k] }}%)</span>@endif</span></div>
            <div class="bar"><span style="width:{{ $pct }}%;background:{{ $pct < 40 ? '#ef4444' : ($pct < 60 ? '#f59e0b' : '#10b981') }}"></span></div></div>
        @empty<p class="muted">No graded exams yet.</p>@endforelse
    </div>
    @endforeach
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Weak areas and what to do</div></div>
    <table><tbody>@forelse($report['weak'] as $w)<tr><td>{{ str_replace('_',' ',$w['group']) }}</td><td><b>{{ $w['name'] }}</b></td><td>{{ $w['pct'] }}%</td><td>{{ $w['tip'] }}</td></tr>@empty<tr><td class="muted">No weak areas below 60%.</td></tr>@endforelse</tbody></table>
</div>
@endsection