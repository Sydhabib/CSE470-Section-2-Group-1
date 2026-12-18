@extends('layouts.app')
@section('title', 'Safety')
@section('header', 'F52 · Community Safety & Misconduct Reporting Tool')
@section('subheader', 'Report harassment, theft, unsafe places or misconduct, anonymously if you want. An upheld report about a person adds a flag (F5) and lowers their trust (F4).')
@section('content')
<div class="card">
    <form method="POST" action="{{ route('safety.store') }}" class="form-grid">@csrf
        <div><label>Category</label><select name="category">@foreach(['harassment','theft','unsafe_facility','misconduct','fraud','other'] as $c)<option>{{ $c }}</option>@endforeach</select></div>
        <div><label>About a person (optional)</label><select name="reported_user_id"><option value="">-</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
        <div><label>Where</label><input name="location"></div>
        <div><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" style="width:auto" name="is_anonymous" value="1"> Hide my name from reviewers</label></div>
        <div style="grid-column:1/-1"><label>What happened?</label><textarea name="description" required minlength="15"></textarea></div>
        <div><button class="btn btn-primary" style="width:100%">Submit report</button></div>
    </form>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">{{ auth()->user()->isAdmin() ? 'All reports' : 'My reports' }}</div></div>
    <table><thead><tr><th>#</th><th>Category</th><th>Reporter</th><th>About</th><th>Description</th><th>Status</th>@if(auth()->user()->isAdmin())<th>Handle</th>@endif</tr></thead><tbody>
    @forelse($reports as $r)<tr><td>{{ $r->id }}</td><td>{{ $r->category }}</td><td>{{ $r->is_anonymous && auth()->user()->isAdmin() ? 'Anonymous' : ($r->reporter->name ?? 'me') }}</td><td>{{ $r->reported?->name }}</td><td>{{ $r->description }}<div class="muted">{{ $r->location }}</div></td>
        <td><span class="badge {{ $r->status==='upheld'?'b-bad':($r->status==='dismissed'?'b-info':'b-warn') }}">{{ $r->status }}</span><div class="muted">{{ $r->admin_note }}</div></td>
        @if(auth()->user()->isAdmin())<td>@if(in_array($r->status, ['open','investigating']))
            <form method="POST" action="{{ route('safety.handle', $r) }}" class="row-actions">@csrf @method('PATCH')<select name="status"><option>investigating</option><option>upheld</option><option>dismissed</option></select><select name="severity"><option>low</option><option selected>medium</option><option>high</option></select><input name="admin_note" placeholder="note"><button class="btn btn-primary btn-sm">Save</button></form>@endif</td>@endif</tr>
    @empty<tr><td colspan="7" class="muted">No reports.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
