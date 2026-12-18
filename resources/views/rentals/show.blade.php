@extends('layouts.app')
@section('title', 'Rental #'.$rental->id)
@section('header', 'Rental #'.$rental->id.': '.$rental->resource->title)
@section('subheader', $rental->borrower->name.' borrows from '.$rental->resource->owner->name.' · '.$rental->start_date->format('d M').' to '.$rental->end_date->format('d M Y').' · status '.strtoupper($rental->status))
@section('content')
@php
    $steps = ['requested' => 'Requested', 'approved' => 'Approved + pre-inspection', 'active' => 'Handed over (escrow held)', 'returned' => 'Returned', 'closed' => 'Closed (escrow released)'];
    $order = array_keys($steps); $pos = array_search($rental->status === 'disputed' ? 'returned' : $rental->status, $order);
@endphp
<div class="card">
    <div class="row-actions">
        @foreach($steps as $k => $label)
            <span class="badge {{ $pos !== false && array_search($k, $order) <= $pos ? 'b-ok' : 'b-info' }}">{{ $loop->iteration }}. {{ $label }}</span>
        @endforeach
        @if($rental->status === 'disputed')<span class="badge b-bad">Disputed: waiting for arbitration (F50)</span>@endif
    </div>
    <dl class="kv section-gap">
        <dt>Rental fee</dt><dd>{{ $rental->rental_fee }} tokens ({{ $rental->days }} days)</dd>
        <dt>Deposit</dt><dd>{{ $rental->deposit_amount }} tokens</dd>
        <dt>Escrow (F14)</dt><dd>@if($rental->escrow){{ $rental->escrow->amount }} tokens · <b>{{ $rental->escrow->status }}</b>@else not held yet (held at handover) @endif</dd>
    </dl>
    <div class="row-actions section-gap">
        @if($isOwner && $rental->status === 'requested')
            <form method="POST" action="{{ route('rentals.decide', $rental) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="approve"><button class="btn btn-success btn-sm">Approve</button></form>
            <form method="POST" action="{{ route('rentals.decide', $rental) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="reject"><button class="btn btn-danger btn-sm">Reject</button></form>
        @endif
        @if($isBorrower && in_array($rental->status, ['requested','approved']))
            <form method="POST" action="{{ route('rentals.cancel', $rental) }}">@csrf @method('PATCH')<button class="btn btn-outline btn-sm">Cancel request</button></form>
        @endif
        @if(auth()->user()->isAdmin() && in_array($rental->status, ['approved','active']))
            <form method="POST" action="{{ route('rentals.resetPins', $rental) }}">@csrf<button class="btn btn-outline btn-sm">Admin: reset PINs</button></form>
        @endif
        <a class="btn btn-outline btn-sm" href="{{ route('messages.show', ['rental', $rental->id]) }}">Chat about this rental (F47)</a>
    </div>
</div>

<div class="grid-2">
    @foreach(['pre' => 'F9 · Pre-rental condition checklist & photo', 'post' => 'F10 · Post-rental return inspection'] as $stage => $title)
    @php $insp = $stage === 'pre' ? $pre : $post; $due = ($stage === 'pre' && $rental->status === 'approved') || ($stage === 'post' && $rental->status === 'active'); @endphp
    <div class="card">
        <div class="card-header"><div class="card-title">{{ $title }}</div></div>
        @if($insp)
            <table><tbody>
            @foreach(config('campussphere.inspection_checklist') as $k => $label)<tr><td>{{ $label }}</td><td>{!! ($insp->checklist[$k] ?? false) ? '<span class="badge b-ok">OK</span>' : '<span class="badge b-bad">Problem</span>' !!}</td></tr>@endforeach
            <tr><td>Overall</td><td>{{ $insp->overall_condition }}</td></tr>
            <tr><td>Notes</td><td>{{ $insp->notes }}</td></tr>
            </tbody></table>
            @if($insp->photo_path)<img src="{{ asset('storage/'.$insp->photo_path) }}" alt="inspection photo" style="max-width:100%;max-height:220px;border-radius:8px;margin-top:10px;">@endif
            <p class="mono section-gap">SHA-256 {{ $insp->sha256 }}<br>aHash {{ $insp->phash ?? 'n/a' }} · by {{ $insp->inspector->name }} {{ $insp->created_at->format('d M H:i') }}</p>
        @elseif($due && $isOwner)
            <form method="POST" action="{{ route('rentals.inspect', $rental) }}" enctype="multipart/form-data" class="inspect-form">
                @csrf <input type="hidden" name="stage" value="{{ $stage }}"><input type="hidden" name="client_ahash" class="ahash">
                @foreach(config('campussphere.inspection_checklist') as $k => $label)
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500;color:var(--text)"><input type="checkbox" style="width:auto" name="checks[{{ $k }}]" value="1" checked> {{ $label }}</label>
                @endforeach
                <div class="form-grid section-gap">
                    <div><label>Overall condition</label><select name="overall_condition">@foreach(array_keys(config('campussphere.conditions')) as $c)<option {{ $c === $rental->resource->condition ? 'selected' : '' }}>{{ $c }}</option>@endforeach<option>damaged</option></select></div>
                    <div><label>Photo</label><input type="file" name="photo" accept="image/*" class="photo" required></div>
                </div>
                <label>Notes</label><input name="notes">
                <button class="btn btn-primary section-gap">Save {{ $stage }}-rental inspection</button>
            </form>
        @else
            <p class="muted">{{ $stage === 'pre' ? 'Recorded by the owner after approval, before handover.' : 'Recorded by the owner when the item comes back.' }}</p>
        @endif
    </div>
    @endforeach
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><div class="card-title">F11 · Pre vs post photo hash check</div></div>
        <p>Hamming distance between the two 64-bit average hashes: <b>{{ $distance ?? 'n/a' }}</b>{{ $distance !== null ? ' / 64' : '' }}</p>
        <p class="section-gap"><span class="badge {{ $distance === null ? 'b-info' : ($distance <= 5 ? 'b-ok' : ($distance <= 12 ? 'b-warn' : 'b-bad')) }}">{{ \App\Services\PhotoHasher::verdict($distance) }}</span></p>
        <p class="muted section-gap">0-5 same condition, 6-12 minor change, over 12 major change. The SHA-256 of each stored photo proves the file was not swapped later. A return with a failed check, "damaged", or distance over 12 opens a dispute automatically instead of releasing the deposit.</p>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title">F12 · 4-digit PIN handshake</div></div>
        @if($rental->status === 'approved')
            @if($isBorrower)<p>Your handover PIN: <b class="mono" style="font-size:22px;letter-spacing:4px">{{ $rental->handover_pin }}</b></p><p class="muted">Tell it to the owner only when you physically receive the item.</p>@endif
            @if($isOwner)
                <p class="muted">When you hand the item over, ask the borrower for their PIN and type it here. This also moves fee + deposit into escrow.</p>
                <form method="POST" action="{{ route('rentals.handover', $rental) }}" class="row-actions section-gap">@csrf<input name="pin" maxlength="4" placeholder="PIN" required><button class="btn btn-primary btn-sm">Confirm handover</button></form>
            @endif
        @elseif($rental->status === 'active')
            @if($isOwner)<p>Your return PIN: <b class="mono" style="font-size:22px;letter-spacing:4px">{{ $rental->return_pin }}</b></p><p class="muted">Record the return inspection, then tell the borrower this PIN when you get the item back.</p>@endif
            @if($isBorrower)
                <p class="muted">When you give the item back, the owner tells you the return PIN. Type it here.</p>
                <form method="POST" action="{{ route('rentals.handover', $rental) }}" class="row-actions section-gap">@csrf<input name="pin" maxlength="4" placeholder="PIN" required><button class="btn btn-primary btn-sm">Confirm return</button></form>
            @endif
        @else
            <p class="muted">No handover due now.{{ $rental->handed_over_at ? ' Handed over '.$rental->handed_over_at->format('d M H:i').'.' : '' }}{{ $rental->returned_at ? ' Returned '.$rental->returned_at->format('d M H:i').'.' : '' }}</p>
        @endif
        <p class="muted section-gap">5 wrong PINs lock the handover until an admin resets it. Wrong tries so far: {{ $rental->pin_attempts }}.</p>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title">F15 · Damage & condition disputes</div></div>
    @foreach($rental->disputes as $d)
        <p><b>Dispute #{{ $d->id }}</b> by {{ $d->raiser->name }}: {{ $d->reason }} (claims {{ $d->claimed_amount }}) · <span class="badge {{ $d->status==='resolved'?'b-ok':'b-warn' }}">{{ $d->status }}</span></p>
        <table class="section-gap"><tbody>@foreach($d->events as $e)<tr><td class="muted">{{ $e->created_at->format('d M H:i') }}</td><td>{{ $e->actor->name ?? 'System' }}</td><td>{{ $e->action }}</td><td>{{ $e->note }}</td></tr>@endforeach</tbody></table>
        @if($d->status !== 'resolved')
            <form method="POST" action="{{ route('disputes.comment', $d) }}" class="row-actions section-gap">@csrf<input name="note" placeholder="Add evidence or a comment" required style="min-width:300px"><button class="btn btn-outline btn-sm">Add to log</button></form>
        @endif
    @endforeach
    @if(in_array($rental->status, ['active','returned']) && $rental->escrow && $rental->escrow->status === 'held')
        <form method="POST" action="{{ route('disputes.store', $rental) }}" class="form-grid section-gap">@csrf
            <div style="grid-column: span 2"><label>Open a dispute: what is wrong?</label><input name="reason" required></div>
            <div><label>Tokens claimed</label><input type="number" name="claimed_amount" value="{{ $rental->deposit_amount }}" min="0"></div>
            <div><button class="btn btn-danger" style="width:100%">Open dispute</button></div>
        </form>
    @elseif($rental->disputes->isEmpty())
        <p class="muted">No disputes.</p>
    @endif
</div>
@endsection
@push('scripts')
<script>
// F11 fallback: compute the 8x8 average hash in the browser (same formula as the server) for servers without GD
document.querySelectorAll('.inspect-form .photo').forEach(function (input) {
    input.addEventListener('change', function () {
        var file = input.files[0]; if (!file) return;
        var img = new Image();
        img.onload = function () {
            var c = document.createElement('canvas'); c.width = 8; c.height = 8;
            var ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0, 8, 8);
            var d = ctx.getImageData(0, 0, 8, 8).data, g = [];
            for (var i = 0; i < 64; i++) g.push(Math.floor(d[i*4]*0.299 + d[i*4+1]*0.587 + d[i*4+2]*0.114));
            var mean = g.reduce(function (a, b) { return a + b; }, 0) / 64, hex = '';
            for (var n = 0; n < 16; n++) { var v = 0; for (var k = 0; k < 4; k++) v = (v << 1) | (g[n*4+k] >= mean ? 1 : 0); hex += v.toString(16); }
            input.form.querySelector('.ahash').value = hex;
        };
        img.src = URL.createObjectURL(file);
    });
});
</script>
@endpush
