@extends('layouts.app')
@section('title', $resource->title)
@section('header', $resource->title)
@section('subheader', 'F8 deposit & fee calculator · F13 rental calendar · owner: ' . $resource->owner->name)
@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">F13 · Availability calendar ({{ $month->format('F Y') }})</div>
            <div class="row-actions"><a class="btn btn-outline btn-sm" href="?month={{ $month->copy()->subMonth()->format('Y-m') }}">&larr;</a><a class="btn btn-outline btn-sm" href="?month={{ $month->copy()->addMonth()->format('Y-m') }}">&rarr;</a></div></div>
        <div class="cal">
            @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)<div class="muted" style="border:none">{{ $d }}</div>@endforeach
            @for($i = 0; $i < $month->copy()->startOfMonth()->dayOfWeek; $i++)<div style="border:none"></div>@endfor
            @foreach($calendar as $date => $free)
                <div class="{{ $free <= 0 ? 'full' : ($free < $resource->quantity ? 'part' : 'free') }}" title="{{ $free }} free">{{ (int) substr($date, 8) }}<div class="muted">{{ $free }}/{{ $resource->quantity }}</div></div>
            @endforeach
        </div>
        <p class="muted section-gap">Green: all units free · amber: some booked · red: fully booked. Approved, active and disputed rentals hold a unit for every day of their range.</p>
        <dl class="kv section-gap">
            <dt>Category</dt><dd>{{ str_replace('_',' ',$resource->category) }} {{ $resource->course_code ? '· '.$resource->course_code : '' }}</dd>
            <dt>Condition</dt><dd>{{ $resource->condition }}</dd>
            <dt>Value / daily fee</dt><dd>{{ $resource->item_value }} / {{ $resource->daily_fee }} tokens</dd>
            <dt>Description</dt><dd>{{ $resource->description }}</dd>
        </dl>
        @if($resource->owner_id === auth()->id())
            <form method="POST" action="{{ route('resources.toggle', $resource) }}" class="section-gap">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">{{ $resource->is_listed ? 'Hide from catalog' : 'List again' }}</button></form>
        @endif
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">F8 · Security deposit & rental fee calculator</div></div>
        <form method="GET" class="form-grid">
            <div><label>From</label><input type="date" name="start" value="{{ $start }}"></div>
            <div><label>To</label><input type="date" name="end" value="{{ $end }}"></div>
            <div><button class="btn btn-outline" style="width:100%">Recalculate</button></div>
        </form>
        @if($quote)
        <table class="section-gap"><tbody>
            <tr><td>{{ $quote['days'] }} day(s) × {{ $resource->daily_fee }}</td><td style="text-align:right">{{ $quote['base_fee'] }}</td></tr>
            <tr><td>Weekly discount (7+ days, 10%)</td><td style="text-align:right">-{{ $quote['discount'] }}</td></tr>
            <tr><th>Rental fee</th><th style="text-align:right">{{ $quote['rental_fee'] }}</th></tr>
            <tr><td>Deposit = value {{ $resource->item_value }} × 50% × condition {{ $quote['condition_factor'] }} × your trust multiplier {{ $quote['trust_multiplier'] }}</td><td style="text-align:right">{{ $quote['deposit'] }}</td></tr>
            <tr><th>Held in escrow at handover</th><th style="text-align:right">{{ $quote['total_hold'] }} tokens</th></tr>
        </tbody></table>
        <p class="section-gap"><span class="badge {{ $free > 0 ? 'b-ok' : 'b-bad' }}">{{ $free }} unit(s) free for the whole range</span></p>
        @if($resource->owner_id !== auth()->id() && auth()->user()->hasPermission('rentals.request'))
            <form method="POST" action="{{ route('rentals.store', $resource) }}" class="section-gap">@csrf
                <input type="hidden" name="start_date" value="{{ $start }}"><input type="hidden" name="end_date" value="{{ $end }}">
                <button class="btn btn-primary" {{ $free > 0 ? '' : 'disabled' }}>Request this rental</button>
            </form>
        @endif
        @endif
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title">Recent rentals of this item</div></div>
    <table><thead><tr><th>#</th><th>Borrower</th><th>Dates</th><th>Status</th></tr></thead><tbody>
    @forelse($rentals as $r)<tr><td>{{ $r->id }}</td><td>{{ $r->borrower->name }}</td><td>{{ $r->start_date->format('d M') }} to {{ $r->end_date->format('d M') }}</td><td>{{ $r->status }}</td></tr>
    @empty<tr><td colspan="4" class="muted">None yet.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
