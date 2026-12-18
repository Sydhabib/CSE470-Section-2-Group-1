@extends('layouts.app')
@section('title', 'Rental Calendar Booking')
@section('header', 'F13 · Rental Calendar Booking')
@section('subheader', 'Pick a listed item, inspect monthly free units, and submit a rental request')
@section('content')
@if($resources->isEmpty())
    <div class="card">
        <p class="muted">No listed items are available yet. <a href="{{ route('resources.index') }}" style="color:#93c5fd">Open the Resource Catalog</a> to list an item first.</p>
    </div>
@else
<div class="card">
    <div class="card-header">
        <div class="card-title">Select Item &amp; Dates</div>
        <div class="row-actions">
            <a class="btn btn-outline btn-sm" href="{{ route('resources.index') }}">Catalog (F6)</a>
            <a class="btn btn-outline btn-sm" href="{{ route('resources.calculator', ['resource_id' => $selected?->id, 'start' => $start, 'end' => $end]) }}">Calculator (F8)</a>
        </div>
    </div>
    <form method="GET" action="{{ route('resources.calendar') }}" class="form-grid">
        <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
        <div>
            <label>Listed item</label>
            <select name="resource_id" onchange="this.form.submit()">
                @foreach($resources as $item)
                    <option value="{{ $item->id }}" @selected($selected && (int) $selected->id === (int) $item->id)>
                        {{ $item->title }} ({{ $item->quantity }} unit(s) · {{ $item->daily_fee }} tk/day)
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Start date</label>
            <input type="date" name="start" value="{{ $start }}" required>
        </div>
        <div>
            <label>End date</label>
            <input type="date" name="end" value="{{ $end }}" required>
        </div>
        <div>
            <button class="btn btn-primary" style="width:100%">Show Calendar</button>
        </div>
    </form>
</div>

@if($selected)
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">{{ $selected->title }} · {{ $month->format('F Y') }}</div>
            <div class="row-actions">
                <a class="btn btn-outline btn-sm" href="{{ route('resources.calendar', ['resource_id' => $selected->id, 'month' => $month->copy()->subMonth()->format('Y-m'), 'start' => $start, 'end' => $end]) }}">&larr;</a>
                <a class="btn btn-outline btn-sm" href="{{ route('resources.calendar', ['resource_id' => $selected->id, 'month' => $month->copy()->addMonth()->format('Y-m'), 'start' => $start, 'end' => $end]) }}">&rarr;</a>
            </div>
        </div>
        <div class="cal">
            @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d)<div class="muted" style="border:none">{{ $d }}</div>@endforeach
            @for($i = 0; $i < $month->copy()->startOfMonth()->dayOfWeek; $i++)<div style="border:none"></div>@endfor
            @foreach($calendar as $date => $dayFree)
                <div class="{{ $dayFree <= 0 ? 'full' : ($dayFree < $selected->quantity ? 'part' : 'free') }}" title="{{ $dayFree }} free">{{ (int) substr($date, 8) }}<div class="muted">{{ $dayFree }}/{{ $selected->quantity }}</div></div>
            @endforeach
        </div>
        <p class="muted section-gap">Green: all units free · amber: some booked · red: fully booked. Approved, active and disputed rentals hold a unit for every day of their range.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Booking Summary</div>
            <a class="btn btn-outline btn-sm" href="{{ route('resources.show', ['resource' => $selected, 'month' => $month->format('Y-m'), 'start' => $start, 'end' => $end]) }}">Item Details</a>
        </div>
        <dl class="kv">
            <dt>Owner</dt><dd>{{ $selected->owner?->name ?? 'Unknown' }}</dd>
            <dt>Category</dt><dd>{{ str_replace('_', ' ', $selected->category) }}{{ $selected->course_code ? ' · ' . $selected->course_code : '' }}</dd>
            <dt>Condition</dt><dd>{{ $selected->condition }}</dd>
            <dt>Total units</dt><dd>{{ $selected->quantity }}</dd>
        </dl>

        @if($dateError)
            <div class="alert alert-bad section-gap">{{ $dateError }}</div>
        @elseif($quote)
            <table class="section-gap"><tbody>
                <tr><td>{{ $quote['days'] }} day(s) × {{ $selected->daily_fee }}</td><td style="text-align:right">{{ $quote['base_fee'] }}</td></tr>
                <tr><td>Weekly discount (7+ days, 10%)</td><td style="text-align:right">-{{ $quote['discount'] }}</td></tr>
                <tr><th>Rental fee</th><th style="text-align:right">{{ $quote['rental_fee'] }}</th></tr>
                <tr><td>Security deposit</td><td style="text-align:right">{{ $quote['deposit'] }}</td></tr>
                <tr><th>Total escrow hold</th><th style="text-align:right">{{ $quote['total_hold'] }} tokens</th></tr>
            </tbody></table>
            <p class="section-gap">
                <span class="badge {{ $free > 0 ? 'b-ok' : 'b-bad' }}">{{ $free }} unit(s) free for {{ $start }} to {{ $end }}</span>
            </p>
            @if((int) $selected->owner_id !== (int) auth()->id() && auth()->user()->hasPermission('rentals.request'))
                <form method="POST" action="{{ route('rentals.store', $selected) }}" class="section-gap">
                    @csrf
                    <input type="hidden" name="start_date" value="{{ $start }}">
                    <input type="hidden" name="end_date" value="{{ $end }}">
                    <button class="btn btn-primary" {{ $free > 0 ? '' : 'disabled' }}>Request this rental</button>
                </form>
            @elseif((int) $selected->owner_id === (int) auth()->id())
                <p class="muted section-gap">You own this item, so you cannot borrow it.</p>
            @else
                <p class="muted section-gap">Your role does not have the <code>rentals.request</code> permission.</p>
            @endif
        @endif
    </div>
</div>
@endif
@endif
@endsection