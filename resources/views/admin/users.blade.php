@extends('layouts.app')
@section('title', 'F5 · Suspension & Flagging')
@section('header', 'F5 · Administrative Account Suspension & Flagging System')
@section('subheader', 'Flags weigh low 1, medium 2, high 3. Open flag weight 5 suspends the account automatically. Role changes feed the RBAC matrix (F3).')

@section('content')
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Total Accounts</div><div class="stat-v">{{ $stats['total'] }}</div></div>
    <div class="stat-box"><div class="stat-k">Active Standing</div><div class="stat-v">{{ $stats['active'] }}</div></div>
    <div class="stat-box"><div class="stat-k">Suspended Accounts</div><div class="stat-v">{{ $stats['suspended'] }}</div></div>
    <div class="stat-box"><div class="stat-k">Recorded Violations</div><div class="stat-v">{{ $stats['violations'] }}</div></div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Filter Governance Registry</div></div>
    <form method="GET" action="{{ route('admin.users.index') }}" class="form-grid">
        <div><label>Name, Email, or ID</label><input type="text" name="search" value="{{ request('search') }}" placeholder="22201739 or email..."></div>
        <div><label>Role</label><select name="role"><option value="">All Roles</option><option value="admin" {{ request('role')==='admin'?'selected':'' }}>Admin</option><option value="faculty" {{ request('role')==='faculty'?'selected':'' }}>Faculty</option><option value="tutor" {{ request('role')==='tutor'?'selected':'' }}>Tutor</option><option value="driver" {{ request('role')==='driver'?'selected':'' }}>Driver</option><option value="student" {{ request('role')==='student'?'selected':'' }}>Student</option></select></div>
        <div><label>Standing</label><select name="status"><option value="">All Statuses</option><option value="active" {{ request('status')==='active'?'selected':'' }}>Active</option><option value="suspended" {{ request('status')==='suspended'?'selected':'' }}>Suspended</option></select></div>
        <div><button type="submit" class="btn btn-primary" style="width:100%;">Filter Registry</button></div>
    </form>
</div>


<div class="card">
    <div class="card-header"><div class="card-title">Open flag queue ({{ $flags->count() }})</div><a class="btn btn-outline btn-sm" href="{{ route('id.queue') }}">ID verification queue (F2)</a></div>
    <table><thead><tr><th>User</th><th>Severity</th><th>Source</th><th>Reason</th><th>By</th><th>Action</th></tr></thead><tbody>
    @forelse($flags as $f)
        <tr><td>{{ $f->user->name }}</td><td><span class="badge {{ $f->severity==='high'?'b-bad':($f->severity==='medium'?'b-warn':'b-info') }}">{{ $f->severity }}</span></td><td>{{ $f->source }}</td><td>{{ $f->reason }}</td><td>{{ $f->flagger->name ?? 'system' }}</td>
        <td class="row-actions">
            <form method="POST" action="{{ route('admin.flags.resolve', $f) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="actioned"><button class="btn btn-success btn-sm">Actioned</button></form>
            <form method="POST" action="{{ route('admin.flags.resolve', $f) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="dismissed"><button class="btn btn-outline btn-sm">Dismiss</button></form>
        </td></tr>
    @empty<tr><td colspan="6" class="muted">No open flags.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Institutional User Governance Registry</div></div>
    <table>
        <thead><tr><th>User & Institutional ID</th><th>Role</th><th>Violations / Flags / Trust</th><th>Status & Audit Reason</th><th>Governance Action</th></tr></thead>
        <tbody>
        @foreach($users as $u)
            <tr>
                <td><strong>{{ $u->name }}</strong><div style="font-size:12px;color:#64748b;">{{ $u->email }} · {{ $u->student_id ?? 'STAFF' }}</div></td>
                <td>@if($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.role', $u) }}" class="row-actions">@csrf @method('PATCH')<select name="role" onchange="this.form.submit()">@foreach(config('campussphere.roles') as $r)<option {{ $u->role===$r?'selected':'' }}>{{ $r }}</option>@endforeach</select></form>@else<b>{{ strtoupper($u->role) }}</b>@endif</td>
                <td><span class="badge {{ $u->violation_count > 0 ? 'b-warn' : 'b-info' }}">{{ $u->violation_count }} suspensions</span> <span class="badge {{ $u->open_flags ? 'b-bad' : 'b-info' }}">{{ $u->open_flags }} open flags</span><div class="muted">trust {{ $u->trust_score }}</div></td>
                <td>
                    @if($u->is_suspended)
                        <span class="badge b-bad">Suspended</span>
                        <div style="font-size:12px;color:#991b1b;margin-top:3px;">{{ $u->flag_reason }}</div>
                    @else
                        <span class="badge b-ok">Active</span>
                    @endif
                </td>
                <td>
                    @if($u->id === auth()->id())
                        <span style="font-size:12px;color:#64748b;">Current Admin (Protected)</span>
                    @elseif($u->is_suspended)
                        <form method="POST" action="{{ route('admin.users.restore', $u) }}">@csrf @method('PATCH')<button class="btn btn-success btn-sm">Restore Access</button></form>
                    @else
                        <form method="POST" action="{{ route('admin.users.flag', $u) }}" style="display:flex;gap:6px;margin-bottom:6px;">
                            @csrf
                            <input type="text" name="reason" placeholder="Flag reason..." required style="max-width:160px;">
                            <select name="severity" style="width:auto"><option>low</option><option>medium</option><option>high</option></select>
                            <button class="btn btn-outline btn-sm">Flag</button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.suspend', $u) }}" style="display:flex;gap:6px;">
                            @csrf @method('PATCH')
                            <input type="text" name="flag_reason" placeholder="Violation reason..." required style="max-width:210px;">
                            <button class="btn btn-danger btn-sm">Flag & Suspend</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
