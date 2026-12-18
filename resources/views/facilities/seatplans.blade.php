@extends('layouts.app')
@section('title', 'Seat Plans')
@section('header', 'F35 · Automated Exam Seat Plan & Room Layout Generator')
@section('subheader', 'Courses take turns by column, so no two students of the same course sit side by side; with 3+ courses the seat in front differs too. A seat is left empty rather than breaking the rule.')
@section('content')
@if(auth()->user()->hasPermission('timetable.generate'))
<div class="card">
    <form method="POST" action="{{ route('seatplans.generate') }}" class="form-grid">@csrf
        <div><label>Title</label><input name="title" value="Midterm seat plan" required></div>
        <div><label>Date</label><input type="date" name="exam_date" value="{{ now()->addWeek()->toDateString() }}"></div>
        <div><label>Start</label><input type="time" name="start_time" value="09:00"></div>
        <div><label>Columns per room</label><input type="number" name="cols" value="6" min="2" max="12"></div>
        <div><label>Courses (Ctrl/Cmd for many)</label><select name="courses[]" multiple size="5">@foreach($courses as $code => $secs)<option value="{{ $code }}" selected>{{ $code }} ({{ $secs->sum('enrolled') }})</option>@endforeach</select></div>
        <div><label>Rooms</label><select name="rooms[]" multiple size="5">@foreach($rooms as $r)<option value="{{ $r->id }}" selected>{{ $r->room_code }} ({{ $r->capacity }})</option>@endforeach</select></div>
        <div><button class="btn btn-primary" style="width:100%">Generate</button></div>
    </form>
</div>
@endif
<div class="card">
    <div class="card-header"><div class="card-title">{{ $plan ? $plan->title.' · '.$plan->exam_date->format('d M Y').' '.$plan->start_time : 'No plan yet' }}</div>
        <form method="GET" class="row-actions"><select name="plan" onchange="this.form.submit()">@foreach($plans as $p)<option value="{{ $p->id }}" {{ $plan && $plan->id===$p->id?'selected':'' }}>{{ $p->title }} #{{ $p->id }}</option>@endforeach</select><button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print</button></form></div>
    @if($plan)
        @php $codes = collect($plan->layout['rooms'])->flatMap(fn($r) => collect($r['grid'])->flatten(1)->pluck('course'))->filter()->unique()->values(); $colors = ['#2563eb','#059669','#d97706','#db2777','#7c3aed','#0891b2']; @endphp
        <p class="muted">@foreach($codes as $i => $c)<span class="badge" style="background:{{ $colors[$i % 6] }}33;color:#fff">{{ $c }}</span> @endforeach · unseated: {{ $plan->layout['unseated'] }}</p>
        @foreach($plan->layout['rooms'] as $room)
            <div class="section-gap"><b>{{ $room['code'] }}</b> <span class="muted">{{ $room['seated'] }}/{{ $room['capacity'] }} seated · front of room at the top</span>
            <div class="seat-grid section-gap" style="grid-template-columns: repeat({{ $room['cols'] }}, 1fr)">
                @foreach($room['grid'] as $row)@foreach($row as $seat)
                    <div style="{{ $seat ? 'background:'.$colors[$codes->search($seat['course']) % 6].'33' : 'opacity:.3' }}">{{ $seat ? substr($seat['student'], strlen($seat['course']) + 1) : '' }}<div class="muted" style="font-size:9px">{{ $seat['course'] ?? '' }}</div></div>
                @endforeach @endforeach
            </div></div>
        @endforeach
    @endif
</div>
@endsection
