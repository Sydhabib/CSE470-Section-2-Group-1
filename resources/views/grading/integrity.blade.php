@extends('layouts.app')
@section('title', 'Integrity report')
@section('header', 'F28 · Anti-Cheating Signal & Tab-Switching Report')
@section('subheader', $attempt->student->name.' · '.$attempt->exam->title)
@section('content')
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Risk level</div><div class="stat-v">{{ $level }}</div><div class="stat-d">score {{ $risk }} (tab hide 3, paste 2, fullscreen exit 2, blur 1, copy 1)</div></div>
    <div class="stat-box"><div class="stat-k">Tab switches</div><div class="stat-v">{{ $counts['tab_hidden'] ?? 0 }}</div></div>
    <div class="stat-box"><div class="stat-k">Paste / copy</div><div class="stat-v">{{ $counts['paste'] ?? 0 }} / {{ $counts['copy'] ?? 0 }}</div></div>
    <div class="stat-box"><div class="stat-k">Resumes (F24)</div><div class="stat-v">{{ $attempt->reconnect_count }}</div></div>
</div>
<div class="card">
    <table><thead><tr><th>Time</th><th>Signal</th><th>Detail</th></tr></thead><tbody>
    @forelse($attempt->events->sortBy('id') as $e)<tr><td>{{ $e->created_at->format('H:i:s') }}</td><td>{{ $e->type }}</td><td>{{ $e->meta }}</td></tr>@empty<tr><td colspan="3" class="muted">No signals recorded.</td></tr>@endforelse
    </tbody></table>
    <p class="muted section-gap">Signals are evidence for the instructor, not an automatic penalty.</p>
</div>
@endsection
