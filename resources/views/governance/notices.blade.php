@extends('layouts.app')
@section('title', 'Notices')
@section('header', 'F51 · Targeted Notice & Announcement Broadcast Engine')
@section('subheader', 'Target by role and/or department; urgent first; expired notices disappear; read receipts show reach')
@section('content')
@if(auth()->user()->hasPermission('notices.publish'))
<div class="card">
    <div class="card-header"><div class="card-title">Publish a notice</div></div>
    <form method="POST" action="{{ route('notices.store') }}" class="form-grid">@csrf
        <div style="grid-column: span 2"><label>Title</label><input name="title" required></div>
        <div><label>Role</label><select name="audience_role"><option value="">Everyone</option>@foreach(config('campussphere.roles') as $r)<option>{{ $r }}</option>@endforeach</select></div>
        <div><label>Department</label><select name="audience_department"><option value="">All</option>@foreach($departments as $d)<option>{{ $d }}</option>@endforeach</select></div>
        <div><label>Priority</label><select name="priority"><option>normal</option><option>important</option><option>urgent</option></select></div>
        <div><label>Expires</label><input type="datetime-local" name="expires_at"></div>
        <div style="grid-column:1/-1"><label>Body</label><textarea name="body" required></textarea></div>
        <div><button class="btn btn-primary" style="width:100%">Broadcast</button></div>
    </form>
</div>
@endif
@foreach($notices as $n)
<div class="card" style="{{ in_array($n->id, $read) ? 'opacity:.7' : '' }}">
    <div class="card-header"><div class="card-title"><span class="badge {{ $n->priority==='urgent'?'b-bad':($n->priority==='important'?'b-warn':'b-info') }}">{{ $n->priority }}</span> {{ $n->title }}</div>
        <span class="muted">{{ $n->author->name }} · {{ $n->created_at->diffForHumans() }} · to {{ $n->audience_role ?? 'everyone' }}{{ $n->audience_department ? ' / '.$n->audience_department : '' }} · {{ $n->reads_count }} read</span></div>
    <p style="white-space:pre-wrap">{{ $n->body }}</p>
    @unless(in_array($n->id, $read))<form method="POST" action="{{ route('notices.read', $n) }}" class="section-gap">@csrf<button class="btn btn-outline btn-sm">Mark as read</button></form>@endunless
</div>
@endforeach
@if($notices->isEmpty())<div class="card"><p class="muted">No notices for you.</p></div>@endif
@endsection
