@extends('layouts.app')
@section('title', 'Deposit & Fee Calculator')
@section('header', 'F8 · Deposit & Fee Calculator')
@section('subheader', 'Preview rental fees, 7+ day weekly discounts, and trust-adjusted escrow deposits')
@section('content')
@php
    $user = auth()->user();
    $refValue = $mode === 'custom' ? $customValue : ($selected ? (int) $selected->item_value : 0);
    $refCondition = $mode === 'custom' ? $customCondition : ($selected ? (string) $selected->condition : '');
@endphp

<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Rental Fee</div>
        <div class="stat-v">{{ $quote ? $quote['rental_fee'] . ' tk' : '—' }}</div>
        <div class="stat-d">{{ $quote ? $quote['days'] . ' day(s)' . ($quote['discount'] > 0 ? ' · 10% off' : '') : 'Pick valid dates' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Security Deposit</div>
        <div class="stat-v">{{ $quote ? $quote['deposit'] . ' tk' : '—' }}</div>
        <div class="stat-d">{{ $quote ? $quote['condition_factor'] . '× cond · ' . $quote['trust_multiplier'] . '× trust' : '50% base value' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Total Escrow Hold</div>
        <div class="stat-v">{{ $quote ? $quote['total_hold'] . ' tk' : '—' }}</div>
        <div class="stat-d">Rental fee + deposit</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Your Trust Score (F4)</div>
        <div class="stat-v">{{ $user->trust_score }}</div>
        <div class="stat-d">{{ $user->trustLabel() }}{{ $quote ? ' · ' . $quote['trust_multiplier'] . '× mult' : '' }}</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Calculate Quote</div>
            <div>
                <a class="btn btn-outline btn-sm" href="{{ route('resources.index') }}">Catalog (F6)</a>
                <a class="btn btn-outline btn-sm" href="{{ route('resources.stock') }}">Live Stock (F7)</a>
            </div>
        </div>

        <div class="section-gap" style="display:flex; gap:8px;">
            <a class="btn btn-sm {{ $mode === 'catalog' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('resources.calculator', ['mode' => 'catalog', 'resource_id' => $selected?->id, 'start' => $start, 'end' => $end]) }}">Catalog Item</a>
            <a class="btn btn-sm {{ $mode === 'custom' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('resources.calculator', ['mode' => 'custom', 'resource_id' => $selected?->id, 'start' => $start, 'end' => $end]) }}">Custom Estimate</a>
        </div>

        @if($mode === 'catalog')
            @if($resources->isEmpty())
                <p class="muted section-gap">No listed items are available yet. Switch to <b>Custom Estimate</b> to test values.</p>
            @else
                <form method="GET" action="{{ route('resources.calculator') }}" class="form-grid section-gap">
                    <input type="hidden" name="mode" value="catalog">
                    <div>
                        <label>Listed item</label>
                        <select name="resource_id" required>
                            @foreach($resources as $item)
                                <option value="{{ $item->id }}" @selected($selected && (int) $selected->id === (int) $item->id)>
                                    {{ $item->title }} ({{ $item->daily_fee }} tk/day · val {{ $item->item_value }} · {{ $item->condition }})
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
                        <button class="btn btn-primary" style="width:100%">Calculate Quote</button>
                    </div>
                </form>
            @endif
        @else
            <form method="GET" action="{{ route('resources.calculator') }}" class="form-grid section-gap">
                <input type="hidden" name="mode" value="custom">
                <div>
                    <label>Item value (tokens)</label>
                    <input type="number" name="item_value" min="0" max="200000" value="{{ $customValue }}" required>
                </div>
                <div>
                    <label>Daily fee (tokens)</label>
                    <input type="number" name="daily_fee" min="0" max="5000" value="{{ $customFee }}" required>
                </div>
                <div>
                    <label>Condition</label>
                    <select name="condition" required>
                        @foreach($conditions as $key => $factor)
                            <option value="{{ $key }}" @selected($customCondition === $key)>
                                {{ ucfirst($key) }} ({{ $factor }}× deposit factor)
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
                    <button class="btn btn-primary" style="width:100%">Estimate Deposit &amp; Fee</button>
                </div>
            </form>
        @endif

        <p class="muted section-gap">Formula: weekly 10% discount applies to rentals of 7+ days. Deposit = 50% × item value × condition factor × trust score multiplier.</p>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Quote Breakdown</div>
            <span class="muted">{{ $mode === 'custom' ? 'What-If Preview' : 'Catalog Item' }}</span>
        </div>

        @if($dateError)
            <div class="alert alert-bad section-gap">{{ $dateError }}</div>
        @elseif($quote)
            <table>
                <tbody>
                    <tr>
                        <td>Item</td>
                        <td style="text-align:right;">
                            @if($mode === 'custom')
                                Custom Estimate
                            @else
                                {{ $selected->title }}
                                @if($selected->course_code) <span class="muted">({{ $selected->course_code }})</span> @endif
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>Date range</td>
                        <td style="text-align:right;">{{ $start }} to {{ $end }} ({{ $quote['days'] }} {{ $quote['days'] === 1 ? 'day' : 'days' }})</td>
                    </tr>
                    <tr>
                        <td>Base rental fee</td>
                        <td style="text-align:right;">{{ $quote['base_fee'] }} tk</td>
                    </tr>
                    <tr>
                        <td>Weekly discount (7+ days)</td>
                        <td style="text-align:right;">{{ $quote['discount'] > 0 ? '-' . $quote['discount'] . ' tk' : '0 tk' }}</td>
                    </tr>
                    <tr>
                        <th>Rental fee</th>
                        <th style="text-align:right;">{{ $quote['rental_fee'] }} tk</th>
                    </tr>
                    <tr>
                        <td>Item value (reference)</td>
                        <td style="text-align:right;">{{ $refValue }} tk</td>
                    </tr>
                    <tr>
                        <td>Condition factor</td>
                        <td style="text-align:right;">{{ $quote['condition_factor'] }}× ({{ ucfirst($refCondition) }})</td>
                    </tr>
                    <tr>
                        <td>Trust multiplier</td>
                        <td style="text-align:right;">{{ $quote['trust_multiplier'] }}×</td>
                    </tr>
                    <tr>
                        <th>Security deposit</th>
                        <th style="text-align:right;">{{ $quote['deposit'] }} tk</th>
                    </tr>
                    <tr>
                        <th>Total escrow hold</th>
                        <th style="text-align:right;">{{ $quote['total_hold'] }} tk</th>
                    </tr>
                </tbody>
            </table>

            @if($mode === 'catalog' && $selected)
                @if($free > 0)
                    <div class="alert alert-ok section-gap">{{ $free }} of {{ $selected->quantity }} unit(s) free for the entire selected range.</div>
                @else
                    <div class="alert alert-bad section-gap">No units are free for this entire date range.</div>
                @endif
                <div class="section-gap">
                    <a class="btn btn-primary" href="{{ route('resources.show', ['resource' => $selected, 'start' => $start, 'end' => $end]) }}">Open Calendar &amp; Book</a>
                </div>
            @endif
        @else
            <p class="muted section-gap">Select an item or switch to Custom Estimate to generate a quote.</p>
        @endif
    </div>
</div>
@endsection