@extends('layouts.app')
@section('title', 'Result')
@section('header', 'Result: '.$attempt->exam->title)
@section('subheader', $attempt->student->name.' · F25 objective auto-grading · F26 written answer evaluation · F31 regrade request')
@section('content')
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Final score</div><div class="stat-v">{{ $attempt->final_score }} / {{ $attempt->max_score }}</div><div class="stat-d">{{ $attempt->percentage() }}%</div></div>
    <div class="stat-box"><div class="stat-k">Objective (F25)</div><div class="stat-v">{{ $attempt->objective_score }}</div></div>
    <div class="stat-box"><div class="stat-k">Written (F26)</div><div class="stat-v">{{ $attempt->subjective_score }}</div></div>
    <div class="stat-box"><div class="stat-k">Instructor adjustment (F27)</div><div class="stat-v">{{ $attempt->override_delta >= 0 ? '+' : '' }}{{ $attempt->override_delta }}</div><div class="stat-d">{{ $attempt->override_reason }}</div></div>
</div>
<div class="card">
    <table><thead><tr><th>#</th><th>Question</th><th>Your answer</th><th>Points</th><th>Feedback</th></tr></thead><tbody>
    @foreach($attempt->question_order as $i => $qid)
        @php $q = $questions->get($qid); $b = ($attempt->breakdown ?? [])[(string)$qid] ?? null; $ans = ($attempt->answers ?? [])[(string)$qid] ?? null; @endphp
        @if($q && $b)
        <tr><td>{{ $i + 1 }}</td><td>{{ \Illuminate\Support\Str::limit($q->prompt, 90) }}<div class="muted">{{ $q->question_type }} · {{ $q->learning_outcome }} · {{ $q->difficulty }}</div></td>
        <td class="{{ $q->question_type==='code'?'mono':'' }}" style="max-width:260px;white-space:pre-wrap">{{ is_array($ans) ? implode(', ', $ans) : \Illuminate\Support\Str::limit((string) $ans, 200) }}</td>
        <td><b>{{ $b['earned'] }}</b> / {{ $b['max_points'] }} @if(!empty($b['adjusted']))<span class="badge b-info">adjusted</span>@endif</td>
        <td>{{ $b['feedback'] ?? '' }}@isset($b['keyword_coverage'])<div class="muted">keywords {{ $b['keyword_coverage'] }}% · similarity {{ $b['semantic_similarity'] }}%</div>@endisset</td></tr>
        @endif
    @endforeach
    </tbody></table>
    <p class="muted section-gap">Multi-select partial credit = max(0, (correct picks - 0.5 × wrong picks) / number of correct answers) × points. Written answers: (0.50 × keyword coverage + 0.35 × cosine similarity to the model answer + 0.15 × length depth) × points.</p>
</div>
@if($attempt->student_id === auth()->id())
<div class="card">
    <div class="card-header"><div class="card-title">F31 · Ask for re-evaluation (within 7 days)</div><a class="btn btn-outline btn-sm" href="{{ route('regrades.index') }}">My requests</a></div>
    @foreach($attempt->regrades as $r)<p>{{ $r->created_at->format('d M') }}: <span class="badge {{ $r->status==='accepted'?'b-ok':($r->status==='rejected'?'b-bad':'b-warn') }}">{{ $r->status }}</span> {{ $r->reason }} @if($r->response)<span class="muted">→ {{ $r->response }} ({{ $r->score_change >= 0 ? '+' : '' }}{{ $r->score_change }})</span>@endif</p>@endforeach
    <form method="POST" action="{{ route('regrades.store', $attempt) }}" class="form-grid section-gap">@csrf
        <div><label>Question</label><select name="question_id"><option value="">Whole exam</option>@foreach($attempt->question_order as $i => $qid)<option value="{{ $qid }}">Q{{ $i+1 }}</option>@endforeach</select></div>
        <div style="grid-column: span 2"><label>Why should it be re-checked?</label><input name="reason" required minlength="15"></div>
        <div><button class="btn btn-primary" style="width:100%">Send request</button></div>
    </form>
</div>
@endif
@endsection
