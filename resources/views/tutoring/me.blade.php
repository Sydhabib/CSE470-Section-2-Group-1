@extends('layouts.app')
@section('title', 'My tutor profile')
@section('header', 'F18 · Interactive Availability & Time-Slot Grid')
@section('subheader', 'One profile per user. Click an empty box on the grid or use the form below. Overlapping slots on the same day are refused.')
@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">{{ $profile ? 'Edit profile' : 'Create your tutor profile' }}</div></div>
        <form method="POST" action="{{ route('tutors.save') }}">@csrf
            <label>Subjects (comma separated)</label><input name="subjects" value="{{ old('subjects', $profile->subjects ?? '') }}" placeholder="Data Structures, Discrete Math" required>
            <label class="section-gap">Course codes (comma separated, spaces are removed)</label><input name="course_codes" value="{{ old('course_codes', $profile->course_codes ?? '') }}" placeholder="CSE220, MAT216">
            <label class="section-gap">Fee per session (tokens)</label><input type="number" name="session_fee" value="{{ old('session_fee', $profile->session_fee ?? 0) }}" min="0">
            <label class="section-gap">Bio</label><textarea name="bio">{{ old('bio', $profile->bio ?? '') }}</textarea>
            <button class="btn btn-primary section-gap">Save profile</button>
        </form>
        @if($profile)<form method="POST" action="{{ route('tutors.delete') }}" class="section-gap" onsubmit="return confirm('Delete your tutor profile?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete profile</button></form>@endif
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">Weekly grid</div></div>
        @if(!$profile)
            <p class="muted">Create your tutor profile first.</p>
        @else
            @php $hours = range(8, 21); @endphp
            <div style="overflow-x:auto">
            <table style="font-size:11px"><thead><tr><th></th>@foreach($days as $d)<th>{{ $d }}</th>@endforeach</tr></thead><tbody>
            @foreach($hours as $h)
                <tr><td class="muted">{{ sprintf('%02d:00', $h) }}</td>
                @foreach($days as $d)
                    @php $hit = $profile->slots->first(fn($s) => $s->day === $d && $s->start_time < sprintf('%02d:00', $h + 1) && $s->end_time > sprintf('%02d:00', $h)); @endphp
                    <td
                        data-day="{{ $d }}"
                        data-start="{{ sprintf('%02d:00', $h) }}"
                        data-end="{{ sprintf('%02d:00', $h + 1) }}"
                        data-free="{{ $hit ? '0' : '1' }}"
                        title="{{ $hit ? $d.' (booked slot)' : 'Click to select '.$d.' '.sprintf('%02d:00', $h).'–'.sprintf('%02d:00', $h + 1) }}"
                        style="cursor:{{ $hit ? 'default' : 'pointer' }};{{ $hit ? 'background:rgba(59,130,246,.35)' : '' }}"
                    >{{ $hit ? '●' : '' }}</td>
                @endforeach</tr>
            @endforeach
            </tbody></table></div>
            <form method="POST" action="{{ route('tutors.slots.add') }}" class="form-grid section-gap">@csrf
                <div><label>Day</label><select id="slot-day" name="day">@foreach($days as $d)<option>{{ $d }}</option>@endforeach</select></div>
                <div><label>Start</label><input id="slot-start" type="time" name="start_time" value="16:00"></div>
                <div><label>End</label><input id="slot-end" type="time" name="end_time" value="17:00"></div>
                <div><button class="btn btn-primary" style="width:100%">Add slot</button></div>
            </form>
            <table class="section-gap"><tbody>
            @foreach($profile->slots as $s)
                <tr><td colspan="2">
                    <form method="POST" action="{{ route('tutors.slots.update', $s) }}" class="row-actions">@csrf @method('PUT')
                        <select name="day">@foreach($days as $d)<option {{ $s->day===$d?'selected':'' }}>{{ $d }}</option>@endforeach</select>
                        <input type="time" name="start_time" value="{{ $s->start_time }}"><input type="time" name="end_time" value="{{ $s->end_time }}">
                        <button class="btn btn-outline btn-sm">Save</button>
                    </form></td>
                    <td><form method="POST" action="{{ route('tutors.slots.remove', $s) }}">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Remove</button></form></td></tr>
            @endforeach
            </tbody></table>
        @endif
    </div>
</div>
<script>
document.querySelectorAll('td[data-free="1"]').forEach(function (cell) {
    cell.addEventListener('click', function () {
        document.querySelectorAll('td[data-picked="1"]').forEach(function (old) {
            old.style.outline = '';
            delete old.dataset.picked;
        });
        document.getElementById('slot-day').value = cell.dataset.day;
        document.getElementById('slot-start').value = cell.dataset.start;
        document.getElementById('slot-end').value = cell.dataset.end;
        cell.style.outline = '2px solid #3b82f6';
        cell.dataset.picked = '1';
    });
});
</script>
@endsection