@extends('layouts.app')
@section('title', $exam->title)
@section('header', $exam->title)
@section('subheader', 'F23 timed engine with auto-save · F24 resume after disconnect · F28 tab-switch detection is on')
@section('content')
<div class="card" style="position:sticky;top:0;z-index:5">
    <div class="row-actions" style="justify-content:space-between">
        <div><b>Time left: <span id="timer" class="mono" style="font-size:18px">--:--</span></b></div>
        <div class="muted" id="saveState">{{ $resumed ? 'Resumed session (reconnect #'.$attempt->reconnect_count.'): your saved answers are back.' : 'New session started.' }}</div>
        <div class="muted">Tab switches: <span id="tabs">{{ $attempt->tab_switches }}</span></div>
    </div>
</div>
<form method="POST" action="{{ route('exams.submit', $attempt) }}" id="examForm">@csrf
@foreach($questions as $i => $q)
    @php $saved = ($attempt->answers ?? [])[(string)$q['id']] ?? null; @endphp
    <div class="card">
        <div class="card-header"><div class="card-title">Q{{ $i + 1 }}. <span class="muted">{{ $q['topic'] }} · {{ $q['learning_outcome'] }} · {{ $q['difficulty'] }} · {{ $q['max_points'] }} pts</span></div></div>
        <p style="white-space:pre-wrap">{{ $q['prompt'] }}</p>
        <div class="section-gap">
        @if($q['question_type'] === 'mcq')
            @foreach($q['options'] as $opt)<label style="display:flex;gap:8px;align-items:center;font-weight:500;color:var(--text)"><input type="radio" style="width:auto" name="answers[{{ $q['id'] }}]" value="{{ $opt }}" {{ $saved === $opt ? 'checked' : '' }}> {{ $opt }}</label>@endforeach
        @elseif($q['question_type'] === 'multi_select')
            @foreach($q['options'] as $opt)<label style="display:flex;gap:8px;align-items:center;font-weight:500;color:var(--text)"><input type="checkbox" style="width:auto" name="answers[{{ $q['id'] }}][]" value="{{ $opt }}" {{ is_array($saved) && in_array($opt, $saved) ? 'checked' : '' }}> {{ $opt }}</label>@endforeach
        @else
            <textarea name="answers[{{ $q['id'] }}]" rows="{{ $q['question_type'] === 'short_answer' ? 3 : 7 }}" class="{{ $q['question_type'] === 'code' ? 'mono' : '' }}">{{ is_string($saved) ? $saved : '' }}</textarea>
        @endif
        </div>
    </div>
@endforeach
<button class="btn btn-primary" onclick="return confirm('Submit now? You cannot change answers after this.')">Submit exam</button>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var remaining = {{ $remaining }}, form = document.getElementById('examForm'), dirty = false, saving = false;
    var csrf = document.querySelector('input[name=_token]').value;
    var queue = []; // F23 auto-save queue: changes wait here until the server confirms

    function collect() {
        var data = {};
        form.querySelectorAll('[name^="answers["]').forEach(function (el) {
            var m = el.name.match(/^answers\[(\d+)\](\[\])?$/); if (!m) return;
            if (el.type === 'radio') { if (el.checked) data[m[1]] = el.value; else if (!(m[1] in data)) data[m[1]] = null; }
            else if (el.type === 'checkbox') { data[m[1]] = data[m[1]] || []; if (el.checked) data[m[1]].push(el.value); }
            else data[m[1]] = el.value;
        });
        return data;
    }
    function post(url, body) {
        return fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}, body: JSON.stringify(body)});
    }
    function flush() {
        if (saving || !queue.length) return;
        saving = true;
        var batch = queue[queue.length - 1]; // latest snapshot wins
        post('{{ route('exams.autosave', $attempt) }}', {answers: batch}).then(function (r) {
            if (r.status === 409) { window.location = '{{ route('exams.result', $attempt) }}'; return; }
            return r.json().then(function (j) {
                queue = []; dirty = false;
                document.getElementById('saveState').textContent = 'Saved ' + j.saved_count + ' answers at ' + j.last_saved_at;
                if (j.remaining !== undefined) remaining = j.remaining;
                try { localStorage.removeItem('exam_{{ $attempt->id }}'); } catch (e) {}
            });
        }).catch(function () {
            // offline: keep the queue and a local copy, retry later (F24)
            document.getElementById('saveState').textContent = 'Offline: answers kept on this device, retrying...';
            try { localStorage.setItem('exam_{{ $attempt->id }}', JSON.stringify(batch)); } catch (e) {}
        }).finally(function () { saving = false; });
    }
    form.addEventListener('input', function () { dirty = true; queue.push(collect()); });
    form.addEventListener('change', function () { dirty = true; queue.push(collect()); });
    setInterval(flush, 5000);
    window.addEventListener('online', flush);

    // restore an unsent local copy after a crash or lost connection
    try {
        var local = JSON.parse(localStorage.getItem('exam_{{ $attempt->id }}') || 'null');
        if (local) { queue.push(local); flush(); }
    } catch (e) {}

    function tick() {
        remaining = Math.max(0, remaining - 1);
        var m = Math.floor(remaining / 60), s = remaining % 60;
        document.getElementById('timer').textContent = m + ':' + (s < 10 ? '0' : '') + s;
        if (remaining <= 0) { form.submit(); }
    }
    tick(); setInterval(tick, 1000);

    // F28 anti-cheating signals
    function signal(type, meta) { post('{{ route('exams.signal', $attempt) }}', {type: type, meta: meta || ''}).then(function (r) { return r.json(); }).then(function (j) { document.getElementById('tabs').textContent = j.tab_switches; }).catch(function () {}); }
    document.addEventListener('visibilitychange', function () { if (document.hidden) signal('tab_hidden', 'left at ' + new Date().toLocaleTimeString()); });
    window.addEventListener('blur', function () { signal('window_blur'); });
    document.addEventListener('copy', function () { signal('copy'); });
    document.addEventListener('paste', function (e) { signal('paste', ((e.clipboardData || {}).getData ? e.clipboardData.getData('text') : '').length + ' chars'); });
})();
</script>
@endpush
