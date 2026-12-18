@extends('layouts.app')
@section('title', $session->title)
@section('header', $session->title)
@section('subheader', ($session->kind === 'class' ? 'Rotating QR attendance' : 'Entrance verification').' · open until '.$session->expires_at->format('H:i'))
@section('content')
<div class="grid-2">
    <div class="card" style="text-align:center">
        @if($session->kind === 'class')
            <div id="qr" style="background:#fff;display:inline-block;padding:12px;border-radius:12px">{!! $qr !!}</div>
            <p class="muted section-gap">New code every 30 s. <span id="count">{{ $session->records->count() }}</span> present.</p>
            <p class="mono muted" id="url" style="word-break:break-all">{{ $url }}</p>
        @else
            <p>Ask the person to open <b>My ID</b> and read the code under their QR (or scan it with a reader that types it here).</p>
            <form method="POST" action="{{ route('attendance.entrance', $session) }}" class="row-actions section-gap" style="justify-content:center">@csrf<input name="code" placeholder="CSID:..." required style="min-width:280px" autofocus><button class="btn btn-primary btn-sm">Verify entry</button></form>
        @endif
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Present ({{ $session->records->count() }})</div></div>
        <table id="list"><tbody>@foreach($session->records->sortByDesc('id') as $r)<tr><td>{{ $r->user->name }}</td><td>{{ $r->user->student_id }}</td><td>{{ $r->created_at->format('H:i:s') }}</td><td>{{ $r->method }}</td></tr>@endforeach</tbody></table>
    </div>
</div>
@endsection
@if($session->kind === 'class')
@push('scripts')
<script>
setInterval(function () {
    fetch('{{ route('attendance.live', $session) }}', {headers: {'Accept': 'application/json'}}).then(r => r.json()).then(function (j) {
        document.getElementById('qr').innerHTML = j.qr; document.getElementById('url').textContent = j.url; document.getElementById('count').textContent = j.count;
        if (!j.open) document.getElementById('qr').style.opacity = .2;
    });
}, 5000);
</script>
@endpush
@endif
