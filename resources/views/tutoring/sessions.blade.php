@extends('layouts.app')
@section('title', 'Tutoring sessions')
@section('header', 'F19 · Session Booking & Confirmation')
@section('subheader', 'pending → confirmed → completed, with declined and cancelled as exits.')
@section('content')
@php $badge = fn($s) => ['pending'=>'b-info','confirmed'=>'b-warn','completed'=>'b-ok','declined'=>'b-bad','cancelled'=>'b-bad'][$s] ?? 'b-info'; @endphp
<div class="card">
    <div class="card-header">
        <div class="card-title">Sessions I booked</div>
        <div class="row-actions">
            <a class="btn btn-outline btn-sm" href="{{ route('tutoring.ratings') }}">Ratings &amp; feedback (F20)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('tutors.index') }}">Find a tutor</a>
        </div>
    </div>
    <table><thead><tr><th>When</th><th>Tutor</th><th>Topic</th><th>Status</th><th>Actions / rating</th></tr></thead><tbody>
    @forelse($asStudent as $s)
        <tr><td>{{ $s->starts_at->format('D d M, H:i') }}</td><td>{{ $s->tutor->user->name }}</td><td>{{ $s->topic }}</td><td><span class="badge {{ $badge($s->status) }}">{{ $s->status }}</span></td>
        <td>
            <div class="row-actions">
            @if(in_array($s->status, ['pending','confirmed']))
                <form method="POST" action="{{ route('tutoring.change', [$s, 'cancel']) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">Cancel</button></form>
            @endif
            <a class="btn btn-outline btn-sm" href="{{ route('messages.show', ['tutoring', $s->id]) }}">Chat</a>
            @if($s->rating)
                <span>Rated {{ str_repeat('★', $s->rating) }} {{ $s->feedback ? '"'.$s->feedback.'"' : '' }}</span>
            @elseif($s->status === 'completed')
                <form method="POST" action="{{ route('tutoring.rate', $s) }}">@csrf
                    <select name="rating">@foreach([5,4,3,2,1] as $n)<option value="{{ $n }}">{{ str_repeat('★',$n) }} ({{ $n }})</option>@endforeach</select>
                    <input name="feedback" placeholder="Feedback (optional)"><button class="btn btn-primary btn-sm">Submit rating</button></form>
            @endif
            </div>
        </td></tr>
    @empty<tr><td colspan="5" class="muted">No sessions booked.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Requests I received as a tutor</div></div>
    <table><thead><tr><th>When</th><th>Student</th><th>Topic</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    @forelse($asTutor as $s)
        <tr><td>{{ $s->starts_at->format('D d M, H:i') }}</td><td>{{ $s->student->name }}</td><td>{{ $s->topic }}</td><td><span class="badge {{ $badge($s->status) }}">{{ $s->status }}</span>@if($s->rating) {{ str_repeat('★', $s->rating) }}@endif</td>
        <td class="row-actions">
            @foreach(\App\Http\Controllers\TutorController::FLOW as $action => $rule)
                @if(in_array($s->status, $rule['from']))
                    <form method="POST" action="{{ route('tutoring.change', [$s, $action]) }}">@csrf @method('PATCH')<button class="btn {{ $action==='decline'||$action==='cancel' ? 'btn-outline' : 'btn-success' }} btn-sm">{{ ucfirst($action) }}</button></form>
                @endif
            @endforeach
            <a class="btn btn-outline btn-sm" href="{{ route('messages.show', ['tutoring', $s->id]) }}">Chat</a>
        </td></tr>
    @empty<tr><td colspan="5" class="muted">No requests (or you have no tutor profile).</td></tr>@endforelse
    </tbody></table>
</div>
@endsection