@extends('layouts.app')
@section('title', 'Instructor Score Override')
@section('header', 'F27 · Instructor Override & Score Adjustment')
@section('subheader', 'Change one question\'s points or add a whole-exam adjustment. A reason is required and every change goes to the audit log (F55).')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div><label>Exam</label><select name="exam" onchange="this.form.submit()">@foreach($exams as $e)<option value="{{ $e->id }}" {{ $exam && $exam->id===$e->id?'selected':'' }}>{{ $e->title }} ({{ $e->course_code }})</option>@endforeach</select></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('grading.integrity_log', ['exam' => $exam?->id]) }}">Tab-Switch Log (F28)</a></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('grading.similarity', ['exam' => $exam?->id]) }}">Similarity check (F29)</a></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('regrades.index') }}">Regrade requests (F31)</a></div>
    </form>
</div>
<div class="card">
    <table><thead><tr><th>Student</th><th>Status</th><th>Score</th><th>Tab switches</th><th>Signals</th><th>Adjust</th></tr></thead><tbody>
    @forelse($attempts as $a)
        <tr><td>{{ $a->student->name }}<div class="muted">reconnects {{ $a->reconnect_count }}</div></td><td>{{ $a->status }}</td>
        <td><a href="{{ route('exams.result', $a) }}" style="color:#93c5fd">{{ $a->final_score }} / {{ $a->max_score }}</a>@if($a->override_delta)<div class="muted">adj {{ $a->override_delta }}</div>@endif</td>
        <td><span class="badge {{ $a->tab_switches >= 3 ? 'b-bad' : ($a->tab_switches ? 'b-warn' : 'b-ok') }}">{{ $a->tab_switches }}</span></td>
        <td><a class="btn btn-outline btn-sm" href="{{ route('grading.integrity', $a) }}">{{ $a->events_count }} {{ $a->events_count === 1 ? 'event' : 'events' }}</a></td>
        <td>@if($a->status === 'graded')
            <form method="POST" action="{{ route('grading.override', $a) }}" class="row-actions">@csrf
                <select name="question_id" onchange="toggleOverrideField(this)"><option value="">Whole exam ±</option>@foreach($a->question_order as $i => $qid)<option value="{{ $qid }}">Q{{ $i+1 }} = </option>@endforeach</select>
                <input type="number" step="0.5" name="points" placeholder="new pts" style="width:85px;display:none" disabled>
                <input type="number" step="0.5" name="delta" placeholder="± delta" style="width:85px">
                <input name="reason" placeholder="Reason" required><button class="btn btn-primary btn-sm">Apply</button>
            </form>@endif</td></tr>
    @empty<tr><td colspan="6" class="muted">No attempts.</td></tr>@endforelse
    </tbody></table>
</div>
<script>
function toggleOverrideField(sel) {
    var form = sel.closest('form');
    var pts = form.querySelector('input[name="points"]');
    var delta = form.querySelector('input[name="delta"]');
    var perQuestion = sel.value !== '';
    pts.style.display = perQuestion ? '' : 'none';
    pts.disabled = !perQuestion;
    delta.style.display = perQuestion ? 'none' : '';
    delta.disabled = perQuestion;
}
</script>
@endsection