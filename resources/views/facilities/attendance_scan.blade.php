@extends('layouts.app')
@section('title', 'Attendance')
@section('header', 'Attendance: '.$session->title)
@section('content')
<div class="card"><div class="alert {{ $status[0] === 'ok' ? 'alert-ok' : 'alert-bad' }}">{{ $status[1] }}</div><a class="btn btn-outline btn-sm" href="{{ route('attendance.index') }}">My attendance</a></div>
@endsection
