@extends('layouts.app')
@section('title', 'My Rentals')
@section('header', 'My Rentals: inspections, PIN handover, escrow')
@section('subheader', 'F9 pre-rental checklist · F10 return inspection · F11 photo hashing · F12 4-digit PIN handshake · F14 deposit hold & release')
@section('content')
@php $badge = fn($s) => ['requested'=>'b-info','approved'=>'b-warn','active'=>'b-warn','returned'=>'b-info','closed'=>'b-ok','disputed'=>'b-bad','rejected'=>'b-bad','cancelled'=>'b-bad'][$s] ?? 'b-info'; @endphp
<div class="card">
    <div class="card-header"><div class="card-title">Items I borrow</div></div>
    <table><thead><tr><th>#</th><th>Item</th><th>Owner</th><th>Dates</th><th>Fee + deposit</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($asBorrower as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->resource->title }}</td><td>{{ $r->resource->owner->name }}</td><td>{{ $r->start_date->format('d M') }} to {{ $r->end_date->format('d M') }}</td>
        <td>{{ $r->rental_fee }} + {{ $r->deposit_amount }}</td><td><span class="badge {{ $badge($r->status) }}">{{ $r->status }}</span></td>
        <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a></td></tr>
    @empty<tr><td colspan="7" class="muted">You have not rented anything. <a href="{{ route('resources.index') }}" style="color:#93c5fd">Browse the catalog</a>.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">My items lent out</div></div>
    <table><thead><tr><th>#</th><th>Item</th><th>Borrower</th><th>Dates</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($asOwner as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->resource->title }}</td><td>{{ $r->borrower->name }} <span class="muted">trust {{ $r->borrower->trust_score }}</span></td><td>{{ $r->start_date->format('d M') }} to {{ $r->end_date->format('d M') }}</td>
        <td><span class="badge {{ $badge($r->status) }}">{{ $r->status }}</span></td>
        <td class="row-actions"><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a>
            @if($r->status === 'requested')
                <form method="POST" action="{{ route('rentals.decide', $r) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="approve"><button class="btn btn-success btn-sm">Approve</button></form>
                <form method="POST" action="{{ route('rentals.decide', $r) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="reject"><button class="btn btn-danger btn-sm">Reject</button></form>
            @endif
        </td></tr>
    @empty<tr><td colspan="6" class="muted">None.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
