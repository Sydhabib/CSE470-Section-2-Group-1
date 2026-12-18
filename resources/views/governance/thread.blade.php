@extends('layouts.app')
@section('title', 'Chat')
@section('header', $title)
@section('subheader', 'F47 booking chat · messages are kept with the booking')
@push('head')<meta http-equiv="refresh" content="20">@endpush
@section('content')
<div class="card" style="max-width:820px">
    <div style="display:flex;flex-direction:column;gap:8px;max-height:460px;overflow-y:auto" id="box">
    @forelse($messages as $m)
        @php $me = $m->sender_id === auth()->id(); @endphp
        <div style="align-self:{{ $me ? 'flex-end' : 'flex-start' }};max-width:75%;background:{{ $me ? 'rgba(59,130,246,.25)' : 'rgba(148,163,184,.12)' }};padding:8px 12px;border-radius:10px">
            <div class="muted">{{ $m->sender->name }} · {{ $m->created_at->format('d M H:i') }}</div>{{ $m->body }}</div>
    @empty<p class="muted">No messages yet. Say hello.</p>@endforelse
    </div>
    <form method="POST" action="{{ route('messages.store', [$type, $id]) }}" class="row-actions section-gap">@csrf<input name="body" placeholder="Write a message" required style="flex:1;min-width:300px" autofocus><button class="btn btn-primary btn-sm">Send</button></form>
</div>
@endsection
@push('scripts')<script>var b = document.getElementById('box'); b.scrollTop = b.scrollHeight;</script>@endpush
