@extends('layouts.app')
@section('title', 'Course Code Matching')
@section('header', 'F17 · Course Code Matching')
@section('subheader', 'Exact normalized matching (CSE 220 → CSE220) with multi-code ranking and quick-pick course chips')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Active Tutors</div>
        <div class="stat-v">{{ $allTutors->count() }}</div>
        <div class="stat-d">With listed profiles</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Covered Courses</div>
        <div class="stat-v">{{ count($codeCounts) }}</div>
        <div class="stat-d">Unique normalized codes</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Matches Shown</div>
        <div class="stat-v">{{ $matches->count() }}</div>
        <div class="stat-d">{{ $requested ? implode(', ', $requested) : 'All tutors' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Quick Links</div>
        <div class="stat-v"><a href="{{ route('tutors.index') }}" style="color:#93c5fd;font-size:16px">Directory (F16)</a></div>
        <div class="stat-d"><a href="{{ route('tutoring.sessions') }}" style="color:#93c5fd">F19 Sessions</a> · <a href="{{ route('tutoring.ratings') }}" style="color:#93c5fd">F20 Ratings</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Match by Course Code(s)</div>
        @if($raw !== '')
            <a class="btn btn-outline btn-sm" href="{{ route('tutors.match') }}">Clear</a>
        @endif
    </div>
    <form method="GET" action="{{ route('tutors.match') }}" class="form-grid">
        <div>
            <label>Course code(s) — comma-separated</label>
            <input type="text" name="codes" value="{{ $raw }}" placeholder="e.g. cse 220, cse 221">
        </div>
        <div>
            <button class="btn btn-primary" style="width:100%">Match Tutors</button>
        </div>
    </form>

    @if(count($codeCounts) > 0)
        <div class="row-actions section-gap" style="flex-wrap:wrap;gap:6px">
            <span class="muted">Quick pick:</span>
            @foreach($codeCounts as $code => $cnt)
                <a class="btn {{ in_array($code, $requested, true) ? 'btn-primary' : 'btn-outline' }} btn-sm"
                   href="{{ route('tutors.match', ['codes' => $code]) }}">
                    {{ $code }} ({{ $cnt }})
                </a>
            @endforeach
        </div>
    @endif
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">
            {{ $requested ? 'Ranked Matches for ' . implode(', ', $requested) : 'All Tutors Ranked by Rating' }}
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Tutor</th>
                <th>Matched Codes</th>
                <th>All Course Codes</th>
                <th>Rating</th>
                <th>Weekly Slots</th>
                <th>Fee</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($matches as $m)
            @php
                $t = $m['tutor'];
                $codes = $t->codeList();
            @endphp
            <tr>
                <td>
                    <b>{{ $t->user?->name ?? 'Unknown' }}</b>
                    <div class="muted">trust {{ $t->user?->trust_score ?? '—' }}</div>
                </td>
                <td>
                    @if($m['total_requested'] === 0)
                        <span class="muted">—</span>
                    @elseif($m['match_count'] > 0)
                        <span class="badge b-ok">{{ $m['match_count'] }}/{{ $m['total_requested'] }} exact</span>
                        <div class="mono muted" style="margin-top:4px">{{ implode(', ', $m['exact']) }}</div>
                    @else
                        <span class="badge b-warn">Partial</span>
                        <div class="mono muted" style="margin-top:4px">{{ implode(', ', $m['partial']) }}</div>
                    @endif
                </td>
                <td class="mono">{{ $codes ? implode(', ', $codes) : '—' }}</td>
                <td>
                    @if($t->rating_count > 0)
                        ★ {{ number_format((float) $t->avg_rating, 1) }} ({{ $t->rating_count }})
                    @else
                        <span class="muted">new</span>
                    @endif
                </td>
                <td>{{ $t->slots->count() }}</td>
                <td>{{ $t->session_fee }} tk</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('tutors.show', $t) }}">View &amp; book</a></td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="muted">No tutors matched <b>{{ $raw }}</b>. Try a different course code or pick one of the chips above.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection