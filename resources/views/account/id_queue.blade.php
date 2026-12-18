@extends('layouts.app')
@section('title', 'ID Verification Queue')
@section('header', 'F2 · Digital ID Credential Verification Queue')
@section('subheader', 'Submissions that passed the automatic checks wait here for a human decision')
@section('content')
<div class="card">
    <div class="card-header"><div class="card-title">Pending ({{ $pending->count() }})</div></div>
    <table>
        <thead><tr><th>User</th><th>Role</th><th>ID number</th><th>Card</th><th>Image SHA-256</th><th>Decision</th></tr></thead>
        <tbody>
        @forelse($pending as $u)
            <tr>
                <td>{{ $u->name }}<div class="muted">{{ $u->email }}</div></td>
                <td>{{ $u->role }}</td>
                <td class="mono">{{ $u->student_id }}</td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('id.document', $u) }}" target="_blank">Open</a></td>
                <td class="mono">{{ substr($u->id_document_hash, 0, 16) }}...</td>
                <td>
                    <div class="row-actions">
                        <form method="POST" action="{{ route('id.review', $u) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="approved"><button class="btn btn-success btn-sm">Approve</button></form>
                        <form method="POST" action="{{ route('id.review', $u) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="rejected"><input name="note" placeholder="Reason" required><button class="btn btn-danger btn-sm">Reject</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Nothing to review.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Recent decisions</div></div>
    <table><thead><tr><th>User</th><th>ID</th><th>Status</th><th>Note</th></tr></thead><tbody>
    @foreach($recent as $u)
        <tr><td>{{ $u->name }}</td><td class="mono">{{ $u->student_id }}</td><td><span class="badge {{ $u->id_status === 'approved' ? 'b-ok' : 'b-bad' }}">{{ $u->id_status }}</span></td><td>{{ $u->id_review_note }}</td></tr>
    @endforeach
    </tbody></table>
</div>
@endsection
