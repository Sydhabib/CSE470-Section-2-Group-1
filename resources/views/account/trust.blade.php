@extends('layouts.app')
@section('title', 'Trust & Reputation')
@section('header', 'F4 · Dynamic User Trust & Reputation Rating Engine')
@section('subheader', 'Rebuilt from real activity: verification, clean rentals, tutor ratings, disputes, late returns, upheld reports, suspensions')
@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">Your score: {{ $trust['score'] }} ({{ $user->trustLabel() }})</div>
            @if(auth()->user()->isAdmin())<form method="POST" action="{{ route('trust.recompute') }}">@csrf<button class="btn btn-outline btn-sm">Recalculate everyone</button></form>@endif
        </div>
        <div class="bar"><span style="width:{{ $trust['score'] }}%"></span></div>
        <table class="section-gap"><tbody>
        @foreach($trust['rows'] as [$label, $pts])<tr><td>{{ $label }}</td><td style="text-align:right;">{{ $pts > 0 ? '+' : '' }}{{ $pts }}</td></tr>@endforeach
        </tbody></table>
        <p class="muted section-gap">What the score changes: deposit multiplier in F8 (80+ pays 50% deposit, 60+ 75%, 40+ 100%, below 40 125%); below 25 you cannot rent items.</p>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Reputation leaderboard</div></div>
        <table><thead><tr><th>User</th><th>Role</th><th>Score</th><th>Band</th></tr></thead><tbody>
        @foreach($leaders as $l)<tr><td>{{ $l->name }}</td><td>{{ $l->role }}</td><td>{{ $l->trust_score }}</td><td>{{ $l->trustLabel() }}</td></tr>@endforeach
        </tbody></table>
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Your score history</div></div>
    <table><thead><tr><th>When</th><th>Event</th><th>Change</th><th>Note</th></tr></thead><tbody>
    @forelse($events as $e)<tr><td>{{ $e->created_at->format('d M H:i') }}</td><td>{{ $e->event }}</td><td>{{ $e->delta > 0 ? '+' : '' }}{{ $e->delta }}</td><td>{{ $e->note }}</td></tr>
    @empty<tr><td colspan="4" class="muted">No changes yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
