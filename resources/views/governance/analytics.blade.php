@extends('layouts.app')
@section('title', 'Utilization analytics')
@section('header', 'F54 · Executive Campus Facility Utilization Analytics Dashboard')
@section('subheader', 'Utilization = booked hours ÷ open hours (08:00-17:00, Fridays closed) per room for the chosen range; seat use = attendees ÷ capacity')
@section('content')
<div class="card">
    <form method="GET" class="form-grid">
        <div><label>From</label><input type="date" name="from" value="{{ $from->toDateString() }}"></div><div><label>To</label><input type="date" name="to" value="{{ $to->toDateString() }}"></div>
        <div><button class="btn btn-primary" style="width:100%">Update</button></div>
        <div><a class="btn btn-outline" style="width:100%;text-align:center" href="{{ route('reports.semester', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">F56 · Download semester PDF</a></div>
    </form>
</div>
<div class="grid-4">
    <div class="stat-box"><div class="stat-k">Average utilization</div><div class="stat-v">{{ $u['overall'] }}%</div><div class="stat-d">{{ $u['days'] }} open days</div></div>
    @foreach(array_slice($kpis, 0, 3, true) as $k => $v)<div class="stat-box"><div class="stat-k">{{ $k }}</div><div class="stat-v">{{ $v }}</div></div>@endforeach
</div>
<div class="grid-4">@foreach(array_slice($kpis, 3, null, true) as $k => $v)<div class="stat-box"><div class="stat-k">{{ $k }}</div><div class="stat-v">{{ $v }}</div></div>@endforeach</div>
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">Room utilization</div></div>
        <table><thead><tr><th>Room</th><th>Bookings</th><th>Hours</th><th style="width:40%">Utilization</th><th>Seat use</th></tr></thead><tbody>
        @foreach(collect($u['rows'])->sortByDesc('util') as $r)<tr><td>{{ $r['room']->room_code }} <span class="muted">{{ $r['room']->room_type }}</span></td><td>{{ $r['bookings'] }}</td><td>{{ $r['hours'] }}</td>
            <td><div class="bar"><span style="width:{{ min(100, $r['util']) }}%"></span></div><span class="muted">{{ $r['util'] }}%</span></td><td>{{ $r['seat_use'] }}%</td></tr>@endforeach
        </tbody></table>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Busiest hours (bookings running in each hour)</div></div>
        @php $max = max(1, max($u['hours'])); @endphp
        <div style="display:flex;align-items:flex-end;gap:8px;height:200px;padding-top:10px">
            @foreach($u['hours'] as $h => $n)<div style="flex:1;text-align:center"><div class="muted">{{ $n }}</div><div style="height:{{ round($n / $max * 160) }}px;background:var(--accent);border-radius:4px 4px 0 0"></div><div class="muted">{{ $h }}</div></div>@endforeach
        </div>
        <p class="muted section-gap">Rooms under 20% are candidates for merging sections; over 80% need more space at peak hours.</p>
    </div>
</div>
@endsection
