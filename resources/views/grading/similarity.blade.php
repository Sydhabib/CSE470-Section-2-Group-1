@extends('layouts.app')
@section('title', 'Similarity check')
@section('header', 'F29 · Similarity Detection & Code/Text Plagiarism Checker')
@section('subheader', 'Pairs of written or code answers to the same question. Score = 0.6 × Jaccard of word 3-grams + 0.4 × cosine. Code is normalised first (comments and spacing removed, names replaced), so renamed variables still match.')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div style="grid-column: span 2"><label>Exam</label><select name="exam">@foreach($exams as $e)<option value="{{ $e->id }}" {{ $exam && $exam->id===$e->id?'selected':'' }}>{{ $e->title }}</option>@endforeach</select></div>
        <div><label>Threshold</label><input type="number" step="0.05" min="0.1" max="1" name="threshold" value="{{ $threshold }}"></div>
        <div><button class="btn btn-primary" style="width:100%">Scan</button></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">{{ count($pairs) }} suspicious pair(s)</div></div>
    @forelse($pairs as $p)
        <div style="border-top:1px solid var(--line);padding:12px 0">
            <p><span class="badge {{ $p['score'] >= 0.85 ? 'b-bad' : 'b-warn' }}">{{ round($p['score']*100) }}%</span> <b>{{ $p['a']->student->name }}</b> vs <b>{{ $p['b']->student->name }}</b> · {{ $p['question']->question_type }} · {{ \Illuminate\Support\Str::limit($p['question']->prompt, 70) }} <span class="muted">(jaccard {{ $p['jaccard'] }}, cosine {{ $p['cosine'] }})</span></p>
            <div class="grid-2 section-gap">
                <pre class="mono" style="white-space:pre-wrap;background:rgba(0,0,0,.25);padding:8px;border-radius:6px">{{ $p['a']->answers[(string)$p['question']->id] }}</pre>
                <pre class="mono" style="white-space:pre-wrap;background:rgba(0,0,0,.25);padding:8px;border-radius:6px">{{ $p['b']->answers[(string)$p['question']->id] }}</pre>
            </div>
        </div>
    @empty<p class="muted">No pair is above the threshold.</p>@endforelse
</div>
@endsection
