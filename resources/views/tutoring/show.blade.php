@extends('layouts.app')
@section('title', $tutor->user->name)
@section('header', 'Tutor: '.$tutor->user->name)
@section('subheader', ($tutor->rating_count ? '★ '.$tutor->avg_rating.' from '.$tutor->rating_count.' ratings' : 'No ratings yet').' · '.$tutor->session_fee.' tokens per session')
@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">About</div></div>
        <dl class="kv"><dt>Subjects</dt><dd>{{ $tutor->subjects }}</dd><dt>Course codes</dt><dd class="mono">{{ $tutor->course_codes }}</dd><dt>Bio</dt><dd>{{ $tutor->bio }}</dd></dl>
        <div class="card-title section-gap">F18 · Weekly availability</div>
        <table class="section-gap"><tbody>@forelse($tutor->slots as $s)<tr><td>{{ $s->day }}</td><td>{{ $s->start_time }} to {{ $s->end_time }}</td></tr>@empty<tr><td class="muted">No slots yet.</td></tr>@endforelse</tbody></table>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">F19 · Book a session</div></div>
        @if($tutor->user_id === auth()->id())
            <p class="muted">This is your own profile.</p>
        @elseif($tutor->slots->isEmpty())
            <p class="muted">The tutor has no free slots.</p>
        @else
            <form method="POST" action="{{ route('tutors.book', $tutor) }}" class="form-grid">@csrf
                <div><label>Weekly slot</label><select name="slot_id">@foreach($tutor->slots as $s)<option value="{{ $s->id }}">{{ $s->day }} {{ $s->start_time }}-{{ $s->end_time }}</option>@endforeach</select></div>
                <div><label>Date (must be that weekday)</label><input type="date" name="date" min="{{ now()->addDay()->toDateString() }}" required></div>
                <div style="grid-column:1/-1"><label>What do you need help with?</label><input name="topic" placeholder="Linked lists, mid prep..."></div>
                <div><button class="btn btn-primary" style="width:100%">Request session</button></div>
            </form>
            <p class="muted section-gap">The session starts as pending; the tutor confirms or declines.</p>
        @endif
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">F20 · Student feedback</div></div>
    <table><tbody>@forelse($reviews as $r)<tr><td>{{ str_repeat('★', $r->rating) }}</td><td>{{ $r->feedback }}</td><td class="muted">{{ $r->student->name }} · {{ $r->starts_at->format('d M Y') }}</td></tr>@empty<tr><td class="muted">No reviews yet.</td></tr>@endforelse</tbody></table>
</div>
@endsection
