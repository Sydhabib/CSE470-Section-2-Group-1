@extends('layouts.app')
@section('title', 'Audit log')
@section('header', 'F55 · Immutable System Action & Administrative Audit Logger')
@section('subheader', 'Append-only: the model refuses updates and deletes, and each row stores the SHA-256 of the row before it, so any change to history breaks the chain')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div><label>Action starts with</label><input name="action" value="{{ request('action') }}" placeholder="rental., exam., user."></div>
        <div><button class="btn btn-primary" style="width:100%">Filter</button></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="?verify=1">Verify hash chain</a></div>
    </form>
    @if($broken !== null)
        <div class="alert {{ $broken === 0 ? 'alert-ok' : 'alert-bad' }} section-gap">{{ $broken === 0 ? 'Chain intact: every row matches its hash and links to the previous one.' : 'Chain broken at row #'.$broken.': history was changed.' }}</div>
    @endif
</div>
<div class="card">
    <table><thead><tr><th>#</th><th>Time</th><th>Actor</th><th>Action</th><th>Subject</th><th>Details</th><th>Hash</th></tr></thead><tbody>
    @foreach($logs as $l)<tr><td>{{ $l->id }}</td><td>{{ $l->created_at->format('d M H:i:s') }}</td><td>{{ $l->actor->name ?? 'system' }}</td><td class="mono">{{ $l->action }}</td><td>{{ $l->subject_type }} {{ $l->subject_id }}</td>
        <td class="mono" style="max-width:260px;word-break:break-all">{{ json_encode($l->details) }}</td><td class="mono" title="prev {{ $l->prev_hash }}">{{ substr($l->hash, 0, 12) }}</td></tr>@endforeach
    </tbody></table>
    <div class="section-gap">{{ $logs->links('pagination::simple-default') }}</div>
</div>
@endsection
