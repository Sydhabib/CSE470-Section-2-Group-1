@extends('layouts.app')
@section('title', 'Find a tutor')
@section('header', 'F16 · Peer Micro-Tutoring Directory')
@section('subheader', 'Browse campus peer tutors by subject or course code, ranked best rated first.')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div style="grid-column: span 2"><label>Subject or course code</label><input name="q" value="{{ $q }}" placeholder="e.g. CSE220 or data structures" autofocus></div>
        <div><button class="btn btn-primary" style="width:100%">Search</button></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('tutors.me') }}">{{ $mine ? 'My tutor profile' : 'Become a tutor' }}</a></div>
    </form>
    <div class="row-actions section-gap"><a class="btn btn-outline btn-sm" href="{{ route('tutors.match') }}">Open Course Code Matching (F17)</a></div>
</div>
<div class="card">
    @if($tutors->isEmpty())<p class="muted">{{ $q ? 'No tutor found for "'.$q.'".' : 'No tutors yet.' }}</p>@endif
    <table>
        <thead><tr><th>Tutor</th><th>Subjects</th><th>Course codes</th><th>Rating</th><th>Weekly slots</th><th>Fee</th><th></th></tr></thead>
        <tbody>
        @foreach($tutors as $t)
            <tr>
                <td><strong>{{ $t->user->name }}</strong><div class="muted">trust {{ $t->user->trust_score }}</div></td>
                <td>{{ $t->subjects }}</td><td class="mono">{{ $t->course_codes }}</td>
                <td>{{ $t->rating_count ? '★ '.$t->avg_rating.' ('.$t->rating_count.')' : 'new' }}</td>
                <td>{{ $t->slots->count() }}</td><td>{{ $t->session_fee }} tk</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('tutors.show', $t) }}">View & book</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
