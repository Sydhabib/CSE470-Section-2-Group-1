@extends('layouts.app')
@section('title', 'Tutor Rating & Feedback')
@section('header', 'F20 · Tutor Rating & Feedback')
@section('subheader', 'Rate completed sessions (1–5 stars, once per session), view tutor averages, and browse student feedback')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Published Reviews</div>
        <div class="stat-v">{{ $reviews->count() }}</div>
        <div class="stat-d">Completed sessions rated</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Campus Avg Rating</div>
        <div class="stat-v">{{ $avgCampus !== null ? '★ ' . number_format($avgCampus, 1) : '—' }}</div>
        <div class="stat-d">Out of 5.0</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Awaiting Your Rating</div>
        <div class="stat-v">{{ $pendingToRate->count() }}</div>
        <div class="stat-d">Your completed sessions</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Rated Tutors</div>
        <div class="stat-v">{{ $ratedTutorCount }}/{{ $tutors->count() }}</div>
        <div class="stat-d"><a href="{{ route('tutoring.sessions') }}" style="color:#93c5fd">F19 Sessions</a> · <a href="{{ route('tutors.index') }}" style="color:#93c5fd">F16 Directory</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Completed Sessions Waiting for Your Rating</div></div>
    <table>
        <thead><tr><th>#</th><th>Tutor</th><th>Topic</th><th>When</th><th>Submit Rating (1–5)</th></tr></thead>
        <tbody>
        @forelse($pendingToRate as $s)
            <tr>
                <td>{{ $s->id }}</td>
                <td>{{ $s->tutor?->user?->name ?? 'Unknown' }}</td>
                <td>{{ $s->topic ?: '—' }}</td>
                <td>{{ $s->starts_at?->format('D d M, H:i') ?? '—' }}</td>
                <td>
                    <form method="POST" action="{{ route('tutoring.rate', $s) }}" class="row-actions">
                        @csrf
                        <select name="rating" required style="width:90px">
                            <option value="5">5 ★</option>
                            <option value="4">4 ★</option>
                            <option value="3">3 ★</option>
                            <option value="2">2 ★</option>
                            <option value="1">1 ★</option>
                        </select>
                        <input type="text" name="feedback" maxlength="255" placeholder="Short feedback (optional)">
                        <button class="btn btn-primary btn-sm">Submit</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">You have no completed sessions waiting for a rating.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Tutor Rating Leaderboard</div></div>
    <table>
        <thead><tr><th>Tutor</th><th>Subjects</th><th>Course Codes</th><th>Average Rating</th><th>Reviews</th><th></th></tr></thead>
        <tbody>
        @forelse($tutors as $t)
            <tr>
                <td>
                    <b>{{ $t->user?->name ?? 'Unknown' }}</b>
                    <div class="muted">trust {{ $t->user?->trust_score ?? '—' }}</div>
                </td>
                <td>{{ $t->subjects }}</td>
                <td class="mono">{{ $t->course_codes ?: '—' }}</td>
                <td>
                    @if($t->rating_count > 0)
                        <span class="badge {{ $t->avg_rating >= 4 ? 'b-ok' : ($t->avg_rating >= 3 ? 'b-warn' : 'b-bad') }}">★ {{ number_format((float) $t->avg_rating, 1) }} / 5</span>
                    @else
                        <span class="badge b-info">new</span>
                    @endif
                </td>
                <td>{{ $t->rating_count }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('tutors.show', $t) }}">Profile</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No tutor profiles yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Recent Student Feedback</div></div>
    <table>
        <thead><tr><th>Session</th><th>Tutor</th><th>Student</th><th>Rating</th><th>Feedback</th><th>Date</th></tr></thead>
        <tbody>
        @forelse($reviews as $rev)
            <tr>
                <td>#{{ $rev->id }}</td>
                <td>{{ $rev->tutor?->user?->name ?? 'Unknown' }}</td>
                <td>{{ $rev->student?->name ?? 'Unknown' }}</td>
                <td><span class="badge {{ $rev->rating >= 4 ? 'b-ok' : ($rev->rating >= 3 ? 'b-warn' : 'b-bad') }}">★ {{ $rev->rating }}/5</span></td>
                <td>{{ $rev->feedback !== '' && $rev->feedback !== null ? $rev->feedback : 'No written feedback.' }}</td>
                <td>{{ $rev->updated_at?->format('d M Y') ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No session ratings have been submitted yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection