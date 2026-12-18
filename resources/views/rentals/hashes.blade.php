@extends('layouts.app')
@section('title', 'Condition Photo Hashing')
@section('header', 'F11 · Condition Photo Hashing')
@section('subheader', ($isAdmin ? 'Campus-wide view · ' : '') . 'SHA-256 tamper verification on stored photos and 64-bit aHash pre/post similarity')
@section('content')
@php
    $integrityBadge = [
        'verified' => ['b-ok', 'Verified'],
        'mismatch' => ['b-bad', 'Hash mismatch'],
        'missing' => ['b-bad', 'File missing'],
        'unreadable' => ['b-warn', 'Unreadable'],
        'no_file' => ['b-info', 'No photo'],
    ];
    $verifiedCount = $records->where('integrity', 'verified')->count();
    $issueCount = $records->whereIn('integrity', ['mismatch', 'missing', 'unreadable'])->count();
@endphp

<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Hashed Photos</div>
        <div class="stat-v">{{ $records->count() }}</div>
        <div class="stat-d">Pre &amp; post combined</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">SHA-256 Verified</div>
        <div class="stat-v">{{ $verifiedCount }}</div>
        <div class="stat-d">Matches file on disk</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Integrity Warnings</div>
        <div class="stat-v">{{ $issueCount }}</div>
        <div class="stat-d">Mismatch or missing</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Pre vs Post Pairs</div>
        <div class="stat-v">{{ $comparisons->count() }}</div>
        <div class="stat-d">Hamming distance checked</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Pre vs Post Visual Hash Comparisons</div>
        <a class="btn btn-outline btn-sm" href="{{ route('rentals.index') }}">My Rentals</a>
    </div>
    <table>
        <thead><tr><th>Rental</th><th>Item</th><th>Pre aHash</th><th>Post aHash</th><th>Distance</th><th>Verdict</th><th></th></tr></thead>
        <tbody>
        @forelse($comparisons as $c)
            @php $d = $c['distance']; @endphp
            <tr>
                <td>#{{ $c['rental']->id }}</td>
                <td>{{ $c['rental']->resource?->title ?? 'Deleted item' }}</td>
                <td class="mono">{{ $c['pre']->phash ?? 'n/a' }}</td>
                <td class="mono">{{ $c['post']->phash ?? 'n/a' }}</td>
                <td><b>{{ $d ?? 'n/a' }}</b>{{ $d !== null ? ' / 64' : '' }}</td>
                <td><span class="badge {{ $d === null ? 'b-info' : ($d <= 5 ? 'b-ok' : ($d <= 12 ? 'b-warn' : 'b-bad')) }}">{{ $c['verdict'] }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $c['rental']) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No rentals have both pre- and post-rental photos yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">SHA-256 Photo Integrity Ledger</div></div>
    <table>
        <thead><tr><th>Rental</th><th>Stage</th><th>Item</th><th>Stored SHA-256</th><th>aHash</th><th>File Check</th><th></th></tr></thead>
        <tbody>
        @forelse($records as $rec)
            @php
                $insp = $rec['inspection'];
                [$cls, $label] = $integrityBadge[$rec['integrity']] ?? ['b-info', $rec['integrity']];
            @endphp
            <tr>
                <td>#{{ $rec['rental']->id }}</td>
                <td>{{ strtoupper($insp->stage) }}</td>
                <td>{{ $rec['rental']->resource?->title ?? 'Deleted item' }}</td>
                <td class="mono" title="{{ $insp->sha256 }}">{{ $insp->sha256 ? substr($insp->sha256, 0, 16) . '...' : 'n/a' }}</td>
                <td class="mono">{{ $insp->phash ?? 'n/a' }}</td>
                <td><span class="badge {{ $cls }}">{{ $label }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $rec['rental']) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No inspection photo hashes have been recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection