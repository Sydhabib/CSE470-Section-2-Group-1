@extends('layouts.app')
@section('title', 'Question Bank')
@section('header', 'F21 · Tagged Question Bank by Difficulty & Learning Outcomes')
@section('subheader', 'Every question has a course, topic, learning outcome (LO), difficulty and type. The exam builder (F22) draws from here.')
@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Bank size per course</div></div>
    <table><thead><tr><th>Course</th><th>Easy</th><th>Medium</th><th>Hard</th></tr></thead><tbody>
    @foreach($summary as $course => $rows)<tr><td class="mono">{{ $course }}</td>@foreach(['easy','medium','hard'] as $d)<td>{{ optional($rows->firstWhere('difficulty',$d))->c ?? 0 }}</td>@endforeach</tr>@endforeach
    </tbody></table>
</div>
<div class="card">
    <form method="GET" class="form-grid">
        <div><label>Course</label><input name="course_code" value="{{ request('course_code') }}"></div>
        <div><label>Difficulty</label><select name="difficulty"><option value="">Any</option>@foreach(['easy','medium','hard'] as $d)<option {{ request('difficulty')===$d?'selected':'' }}>{{ $d }}</option>@endforeach</select></div>
        <div><label>LO</label><input name="learning_outcome" value="{{ request('learning_outcome') }}" placeholder="LO2"></div>
        <div><label>Topic</label><input name="topic" value="{{ request('topic') }}"></div>
        <div><button class="btn btn-primary" style="width:100%">Filter</button></div>
    </form>
    <table class="section-gap"><thead><tr><th>Course</th><th>LO</th><th>Topic</th><th>Diff.</th><th>Type</th><th>Prompt</th><th>Pts</th><th></th></tr></thead><tbody>
    @foreach($questions as $q)
        <tr><td class="mono">{{ $q->course_code }}</td><td>{{ $q->learning_outcome }}</td><td>{{ $q->topic }}</td><td><span class="badge {{ $q->difficulty==='easy'?'b-ok':($q->difficulty==='medium'?'b-warn':'b-bad') }}">{{ $q->difficulty }}</span></td><td>{{ $q->question_type }}</td>
        <td>{{ \Illuminate\Support\Str::limit($q->prompt, 80) }}@if($q->options)<div class="muted">{{ implode(' | ', $q->options) }}</div>@endif<div class="muted">Key: {{ is_array($q->answerKey()) ? implode(', ', $q->answerKey()) : \Illuminate\Support\Str::limit($q->answerKey(), 60) }}</div></td>
        <td>{{ $q->max_points }}</td>
        <td><form method="POST" action="{{ route('questions.destroy', $q) }}" onsubmit="return confirm('Delete question?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">×</button></form></td></tr>
    @endforeach
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Add a question</div></div>
    <form method="POST" action="{{ route('questions.store') }}" class="form-grid">@csrf
        <div><label>Course</label><input name="course_code" value="{{ old('course_code','CSE470') }}" required></div>
        <div><label>Topic</label><input name="topic" value="{{ old('topic') }}" required></div>
        <div><label>Learning outcome</label><input name="learning_outcome" value="{{ old('learning_outcome','LO1') }}" required></div>
        <div><label>Difficulty</label><select name="difficulty"><option>easy</option><option>medium</option><option>hard</option></select></div>
        <div><label>Type</label><select name="question_type"><option value="mcq">MCQ</option><option value="multi_select">Multi-select</option><option value="short_answer">Short answer</option><option value="essay">Essay</option><option value="code">Code</option></select></div>
        <div><label>Points</label><input type="number" step="0.5" name="max_points" value="{{ old('max_points', 5) }}"></div>
        <div style="grid-column:1/-1"><label>Prompt</label><textarea name="prompt" required>{{ old('prompt') }}</textarea></div>
        <div style="grid-column: span 2"><label>Options (one per line, MCQ / multi-select)</label><textarea name="options">{{ old('options') }}</textarea></div>
        <div style="grid-column: span 2"><label>Correct answer (MCQ: the option text; multi-select: comma separated; written: model answer)</label><textarea name="correct_answer">{{ old('correct_answer') }}</textarea></div>
        <div style="grid-column: span 2"><label>Rubric keywords (comma separated, written answers)</label><input name="rubric_keywords" value="{{ old('rubric_keywords') }}"></div>
        <div><button class="btn btn-primary" style="width:100%">Add to bank</button></div>
    </form>
</div>
@endsection
