@extends('layouts.app')
@section('title', 'Regrade requests')
@section('header', 'F31 · Post-Exam Re-Evaluation & Regrading Request Workflow')
@section('subheader', 'Students ask within 7 days of grading (one pending request per exam); the instructor accepts with new points or rejects with a reply')
@section('content')
<div class="card">
    <table><thead><tr><th>When</th><th>Student</th><th>Exam</th><th>Q</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead><tbody>
    @forelse($requests as $r)
        <tr><td>{{ $r->created_at->format('d M H:i') }}</td><td>{{ $r->student->name }}</td><td><a href="{{ route('exams.result', $r->attempt) }}" style="color:#93c5fd">{{ $r->attempt->exam->title }}</a></td>
        <td>{{ $r->question_id ? 'Q'.(array_search($r->question_id, $r->attempt->question_order) + 1) : 'all' }}</td><td>{{ $r->reason }}</td>
        <td><span class="badge {{ $r->status==='accepted'?'b-ok':($r->status==='rejected'?'b-bad':'b-warn') }}">{{ $r->status }}</span>@if($r->response)<div class="muted">{{ $r->response }} ({{ $r->score_change >= 0 ? '+' : '' }}{{ $r->score_change }})</div>@endif</td>
        <td>@if($r->status === 'pending' && auth()->user()->hasPermission('exams.grade'))
            <form method="POST" action="{{ route('regrades.decide', $r) }}" class="row-actions">@csrf @method('PATCH')
                <select name="decision"><option value="accepted">Accept</option><option value="rejected">Reject</option></select>
                @if($r->question_id)<input type="number" step="0.5" name="new_points" placeholder="new pts (now {{ ($r->attempt->breakdown ?? [])[(string)$r->question_id]['earned'] ?? '' }})" style="width:120px">@endif
                <input name="response" placeholder="Reply" required><button class="btn btn-primary btn-sm">Save</button></form>@endif</td></tr>
    @empty<tr><td colspan="7" class="muted">No requests.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
