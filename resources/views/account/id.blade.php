@extends('layouts.app')

@section('title', 'Digital ID Verification')
@section('header', 'Digital ID Verification (F2)')
@section('subheader', '4-stage campus ID pipeline: format, uniqueness, SHA-256 hash & admin review')

@section('content')
@php
    $status = $user->id_status ?: 'none';
    $badgeClass = match ($status) {
        'approved' => 'b-ok',
        'pending' => 'b-warn',
        'rejected' => 'b-bad',
        default => 'b-info',
    };
    $statusLabel = match ($status) {
        'approved' => 'Approved',
        'pending' => 'Pending Review',
        'rejected' => 'Rejected',
        default => 'None',
    };
@endphp

<div class="grid-4">
    <div class="stat-box">
        <div class="stat-k">Verification Status</div>
        <div class="stat-v">{{ $statusLabel }}</div>
        <div class="stat-d"><span class="badge {{ $badgeClass }}">{{ strtoupper($status) }}</span></div>
    </div>
    <div class="stat-box">
        <div class="stat-k">ID Number</div>
        <div class="stat-v mono">{{ $user->student_id ?? '—' }}</div>
        <div class="stat-d">{{ $user->student_id ? 'Recorded on account' : 'No ID submitted' }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Account Role</div>
        <div class="stat-v" style="text-transform:capitalize;">{{ $user->role }}</div>
        <div class="stat-d">Format: {{ $idHint }}</div>
    </div>
    <div class="stat-box">
        <div class="stat-k">Document Hash</div>
        <div class="stat-v mono" style="font-size:16px;">
            {{ $user->id_document_hash ? substr($user->id_document_hash, 0, 12) . '…' : '—' }}
        </div>
        <div class="stat-d">{{ $user->id_document_hash ? 'SHA-256 verified unique' : 'Awaiting upload' }}</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">Submit Digital ID for Verification</div>
            <div class="row-actions">
                <a href="{{ route('account.show') }}" class="btn btn-outline btn-sm">Back to Account</a>
                @if($user->isAdmin())
                    <a href="{{ route('id.queue') }}" class="btn btn-outline btn-sm">Admin Review Queue</a>
                @endif
            </div>
        </div>

        <p class="muted" style="margin-bottom:14px;">
            Pipeline: 1) ID format check for your role ({{ $user->role }}) &middot;
            2) ID number not used by another account &middot;
            3) Card file hash (SHA-256) not reused &middot;
            4) Admin review.
        </p>

        @if($status === 'approved')
            <div class="alert alert-ok">Your ID is approved. Uploading a new file will reset your status to <strong>Pending Review</strong>.</div>
        @elseif($status === 'pending')
            <div class="alert" style="background:rgba(245,158,11,0.14);border:1px solid rgba(245,158,11,0.35);color:#fde68a;">
                Your submission is currently waiting for admin review. Uploading again will replace the pending submission.
            </div>
        @elseif($status === 'rejected' && $user->id_review_note)
            <div class="alert alert-bad">
                <strong>Rejection note:</strong> {{ $user->id_review_note }}
            </div>
        @endif

        <form method="POST" action="{{ route('id.submit') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr;">
                <div>
                    <label for="student_id">ID number</label>
                    <input
                        id="student_id"
                        name="student_id"
                        type="text"
                        maxlength="30"
                        value="{{ old('student_id', $user->student_id) }}"
                        placeholder="{{ $idExample }}"
                        required
                    >
                    <div class="muted" style="margin-top:4px;">Required format: {{ $idHint }}</div>
                </div>

                <div>
                    <label for="id_card">ID card photo / PDF</label>
                    <input
                        id="id_card"
                        name="id_card"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        required
                    >
                    <div class="muted" style="margin-top:4px;">Accepted: JPG, JPEG, PNG, or PDF (max 4 MB).</div>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary">Submit for verification</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Current Verification Record</div>
            <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
        </div>

        <dl class="kv">
            <dt>Email</dt>
            <dd>{{ $user->email }}</dd>

            <dt>ID Number</dt>
            <dd class="mono">{{ $user->student_id ?? 'Not submitted' }}</dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></dd>

            <dt>Review Note</dt>
            <dd>{{ $user->id_review_note ?: '—' }}</dd>

            <dt>SHA-256 Hash</dt>
            <dd class="mono" style="word-break:break-all;">{{ $user->id_document_hash ?? '—' }}</dd>

            <dt>Uploaded Document</dt>
            <dd>
                @if($user->id_document_path)
                    <a href="{{ route('id.document', $user) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">View uploaded ID</a>
                @else
                    <span class="muted">None uploaded</span>
                @endif
            </dd>
        </dl>
    </div>
</div>
@endsection