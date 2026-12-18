@extends('layouts.app')
@section('title', 'Wallet')
@section('header', 'F48 · Internal Double-Entry Token & Ledger Engine')
@section('subheader', 'Every movement is one transaction with lines; total debit always equals total credit. Balance = credits in - debits out.')
@section('content')
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">My balance</div><div class="stat-v">{{ $wallet->balance() }}</div><div class="stat-d">campus tokens</div></div>
    @if($book)
        <div class="stat-box"><div class="stat-k">Total debits</div><div class="stat-v">{{ $book['trial']['debit'] }}</div></div>
        <div class="stat-box"><div class="stat-k">Total credits</div><div class="stat-v">{{ $book['trial']['credit'] }}</div></div>
        <div class="stat-box"><div class="stat-k">Trial balance</div><div class="stat-v">{{ $book['trial']['balanced'] ? 'Balanced' : 'BROKEN' }}</div></div>
    @endif
</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">Send tokens</div></div>
        <form method="POST" action="{{ route('wallet.transfer') }}" class="form-grid">@csrf
            <div><label>To</label><select name="to">@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
            <div><label>Amount</label><input type="number" name="amount" min="1" required></div>
            <div><label>Memo</label><input name="memo" required></div>
            <div><button class="btn btn-primary" style="width:100%">Send</button></div>
        </form>
        @if($book)
        <div class="card-title section-gap">Admin: grant from treasury</div>
        <form method="POST" action="{{ route('wallet.grant') }}" class="form-grid section-gap">@csrf
            <div><label>To</label><select name="to">@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
            <div><label>Amount</label><input type="number" name="amount" min="1" required></div><div><label>Memo</label><input name="memo" value="Semester top-up" required></div>
            <div><button class="btn btn-outline" style="width:100%">Grant</button></div>
        </form>
        @endif
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">My statement</div></div>
        <table><thead><tr><th>When</th><th>Memo</th><th>In</th><th>Out</th></tr></thead><tbody>
        @forelse($entries as $e)<tr><td>{{ $e->created_at->format('d M H:i') }}</td><td>{{ $e->transaction->memo }}</td><td style="color:#34d399">{{ $e->credit ?: '' }}</td><td style="color:#f87171">{{ $e->debit ?: '' }}</td></tr>@empty<tr><td colspan="4" class="muted">No entries.</td></tr>@endforelse
        </tbody></table>
    </div>
</div>
@if($book)
<div class="grid-2">
    <div class="card"><div class="card-header"><div class="card-title">Chart of accounts</div></div>
        <table><thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Balance</th></tr></thead><tbody>@foreach($book['accounts'] as $row)<tr><td class="mono">{{ $row['a']->code }}</td><td>{{ $row['a']->name }}</td><td>{{ $row['a']->type }}</td><td>{{ $row['balance'] }}</td></tr>@endforeach</tbody></table></div>
    <div class="card"><div class="card-header"><div class="card-title">Journal (latest)</div></div>
        <table><tbody>@foreach($book['recent'] as $tx)<tr><td class="muted">#{{ $tx->id }} {{ $tx->created_at->format('d M H:i') }}</td><td>{{ $tx->memo }}@foreach($tx->entries as $en)<div class="mono muted">{{ $en->debit ? 'Dr '.$en->debit : '   Cr '.$en->credit }} {{ $en->account->code }}</div>@endforeach</td></tr>@endforeach</tbody></table></div>
</div>
@endif
@endsection
