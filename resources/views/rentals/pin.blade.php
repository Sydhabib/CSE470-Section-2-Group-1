@extends('layouts.app')
@section('title', '4-Digit PIN Handshake')
@section('header', 'F12 · 4-Digit PIN Handshake')
@section('subheader', ($isAdmin ? 'Campus-wide monitoring (PIN values remain hidden from admins) · ' : '') . 'Pickup & return PIN readiness, attempt lockouts, and direct links to enter each PIN')
@section('content')
<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Awaiting Pickup PIN</div>
        <div class="stat-v">{{ $awaitingPickup->count() }}</div>
        <div class="stat-d">Approved rentals</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Awaiting Return PIN</div>
        <div class="stat-v">{{ $awaitingReturn->count() }}</div>
        <div class="stat-d">Active rentals</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Locked (5 tries)</div>
        <div class="stat-v">{{ $lockedCount }}</div>
        <div class="stat-d">Needs admin reset</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Quick Links</div>
        <div class="stat-v"><a href="{{ route('rentals.index') }}" style="color:#93c5fd;font-size:16px">My Rentals</a></div>
        <div class="stat-d"><a href="{{ route('rentals.pre_rental') }}" style="color:#93c5fd">F9</a> · <a href="{{ route('rentals.returns') }}" style="color:#93c5fd">F10</a> · <a href="{{ route('escrow.index') }}" style="color:#93c5fd">F14 Escrow</a></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Pickup Handovers (Approved → Active + Escrow Hold)</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Pre-Check (F9)</th><th>Your PIN / Next Step</th><th>Attempts</th><th></th></tr></thead>
        <tbody>
        @forelse($awaitingPickup as $r)
            @php
                $isBorrower = (int) $r->borrower_id === $uid;
                $isOwner = $r->resource && (int) $r->resource->owner_id === $uid;
                $preDone = $r->inspection('pre') !== null;
            @endphp
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->resource?->title ?? 'Deleted item' }}</td>
                <td><span class="badge {{ $preDone ? 'b-ok' : 'b-warn' }}">{{ $preDone ? 'Done' : 'Required first' }}</span></td>
                <td>
                    @if($isBorrower && $r->handover_pin)
                        Your pickup PIN: <b class="mono" style="letter-spacing:3px">{{ $r->handover_pin }}</b>
                    @elseif($isOwner)
                        {{ $preDone ? 'Ask borrower for PIN on rental page' : 'Record F9 checklist first' }}
                    @else
                        Borrower shares PIN with owner
                    @endif
                </td>
                <td><span class="badge {{ $r->pin_attempts >= 5 ? 'b-bad' : 'b-info' }}">{{ $r->pin_attempts }}/5{{ $r->pin_attempts >= 5 ? ' locked' : '' }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No rentals are currently waiting for a pickup PIN handshake.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">Return Handovers (Active → Returned + Escrow Settle / Dispute)</div></div>
    <table>
        <thead><tr><th>#</th><th>Item</th><th>Post-Check (F10)</th><th>Your PIN / Next Step</th><th>Attempts</th><th></th></tr></thead>
        <tbody>
        @forelse($awaitingReturn as $r)
            @php
                $isBorrower = (int) $r->borrower_id === $uid;
                $isOwner = $r->resource && (int) $r->resource->owner_id === $uid;
                $postDone = $r->inspection('post') !== null;
            @endphp
            <tr>
                <td>{{ $r->id }}</td>
                <td>{{ $r->resource?->title ?? 'Deleted item' }}</td>
                <td><span class="badge {{ $postDone ? 'b-ok' : 'b-warn' }}">{{ $postDone ? 'Done' : 'Required first' }}</span></td>
                <td>
                    @if($isOwner && $r->return_pin)
                        Your return PIN: <b class="mono" style="letter-spacing:3px">{{ $r->return_pin }}</b>
                    @elseif($isBorrower)
                        {{ $postDone ? 'Ask owner for return PIN on rental page' : 'Wait for owner F10 inspection' }}
                    @else
                        Owner shares PIN with borrower
                    @endif
                </td>
                <td><span class="badge {{ $r->pin_attempts >= 5 ? 'b-bad' : 'b-info' }}">{{ $r->pin_attempts }}/5{{ $r->pin_attempts >= 5 ? ' locked' : '' }}</span></td>
                <td><a class="btn btn-outline btn-sm" href="{{ route('rentals.show', $r) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No active rentals are currently waiting for a return PIN handshake.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="muted section-gap">5 wrong PIN entries lock that handover until an admin opens the rental and clicks <b>Admin: reset PINs</b>.</p>
</div>
@endsection