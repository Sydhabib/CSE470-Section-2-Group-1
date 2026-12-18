@extends('layouts.app')
@section('title', 'Messages')
@section('header', 'F47 · Direct Transaction Messaging Linked to Bookings')
@section('subheader', 'Each chat belongs to one booking: a rental, tutoring session, room booking, consultation or equipment loan. Only the people in it can read it.')
@section('content')
<div class="card">
    <table><thead><tr><th>Booking</th><th>Type</th><th>Status</th><th>Last message</th><th></th></tr></thead><tbody>
    @forelse($threads as $t)<tr><td>{{ $t['title'] }}</td><td>{{ str_replace('_',' ',$t['type']) }}</td><td>{{ $t['status'] }}</td>
        <td>@if($t['last'])<b>{{ $t['last']->sender->name }}:</b> {{ \Illuminate\Support\Str::limit($t['last']->body, 60) }} <span class="muted">{{ $t['last']->created_at->diffForHumans() }}</span>@else<span class="muted">no messages</span>@endif</td>
        <td><a class="btn btn-outline btn-sm" href="{{ route('messages.show', [$t['type'], $t['id']]) }}">Open</a></td></tr>
    @empty<tr><td colspan="5" class="muted">You have no bookings yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
