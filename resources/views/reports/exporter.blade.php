@extends('layouts.app')
@section('title', 'Semester PDF Exporter')
@section('header', 'F56 · Semester PDF Exporter')
@section('subheader', 'Pick a reporting window, preview the HTML summary, or download the A4 PDF report (generated locally via Dompdf)')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Total Users</div>
        <div class="stat-v">{{ $summary['users'] }}</div>
        <div class="stat-d">Across {{ $summary['rooms'] }} room(s)</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Rentals &amp; Tutoring</div>
        <div class="stat-v">{{ $summary['rentals'] + $summary['tutoring'] }}</div>
        <div class="stat-d">{{ $summary['rentals'] }} rental(s) · {{ $summary['tutoring'] }} session(s)</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Graded Exams</div>
        <div class="stat-v">{{ $summary['exams'] }}</div>
        <div class="stat-d">In selected range</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Late Fees Logged</div>
        <div class="stat-v">{{ $summary['late_fees'] }}</div>
        <div class="stat-d">Tokens returned in range</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Report Window &amp; Export</div>
        <a class="btn btn-outline btn-sm" href="{{ route('analytics.dashboard') }}">Utilization Analytics (F54)</a>
    </div>
    <form method="GET" action="{{ route('reports.exporter') }}" class="form-grid">
        <div>
            <label>From date</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" required>
        </div>
        <div>
            <label>To date</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" required>
        </div>
        <div>
            <label>&nbsp;</label>
            <button class="btn btn-outline" style="width:100%">Update Preview Counts</button>
        </div>
        <div>
            <label>&nbsp;</label>
            <a class="btn btn-primary" style="width:100%;text-align:center" href="{{ route('reports.semester', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">Download PDF</a>
        </div>
    </form>
    <div class="row-actions section-gap" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
        <span class="muted">Window: <strong>{{ $from->format('d M Y') }}</strong> to <strong>{{ $to->format('d M Y') }}</strong> · Maintenance: {{ $summary['maintenance'] }} · Safety: {{ $summary['safety'] }} · Clubs: {{ $summary['clubs'] }}</span>
        <a class="btn btn-outline btn-sm" target="_blank" href="{{ route('reports.semester', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'html' => 1]) }}">Preview HTML Report</a>
    </div>
</div>
@endsection