<?php

namespace App\Http\Controllers;

use App\Models\EscrowHold;
use App\Models\Rental;
use App\Models\RentalDispute;
use App\Services\AuditLogger;
use App\Services\EscrowService;
use App\Services\TrustScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// F15 dispute audit log, F49 escrow overview, F50 arbitration panel
class DisputeController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $q = RentalDispute::with(['rental.resource.owner', 'rental.borrower', 'raiser', 'events.actor'])
            ->latest()
            ->orderByDesc('id');
        if (!$u->isAdmin()) {
            $uid = (int) $u->id;
            $q->whereHas('rental', fn ($r) => $r->where(
                fn ($sub) => $sub->where('borrower_id', $uid)
                    ->orWhereHas('resource', fn ($x) => $x->where('owner_id', $uid))
            ));
        }
        return view('disputes.index', ['disputes' => $q->get()]);
    }

    public function store(Request $request, Rental $rental): RedirectResponse
    {
        $uid = (int) $request->user()->id;
        $v = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:255'],
            'claimed_amount' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $reason = trim($v['reason']);
        if (mb_strlen($reason) < 10) {
            return back()->withInput()->withErrors(['reason' => 'Please provide at least 10 characters explaining the dispute.']);
        }
        $claimed = (int) $v['claimed_amount'];

        $abortStatus = null;
        $error = null;
        DB::transaction(function () use ($rental, $uid, $reason, $claimed, &$abortStatus, &$error) {
            $lockedRental = Rental::with('resource')->whereKey($rental->id)->lockForUpdate()->firstOrFail();
            $ownerId = $lockedRental->resource?->owner_id;
            if ((int) $lockedRental->borrower_id !== $uid && ($ownerId === null || (int) $ownerId !== $uid)) {
                $abortStatus = 403;
                return;
            }
            $lockedHold = EscrowHold::where('rental_id', $lockedRental->id)->lockForUpdate()->first();
            if (!in_array($lockedRental->status, ['active', 'returned'], true) || !$lockedHold || $lockedHold->status !== 'held') {
                $error = ['reason' => 'A dispute can be opened only while the escrow is held.'];
                return;
            }
            if ($lockedRental->disputes()->where('status', '!=', 'resolved')->lockForUpdate()->exists()) {
                $error = ['reason' => 'An open dispute already exists for this rental.'];
                return;
            }
            $holdAmount = (int) $lockedHold->amount;
            if ($claimed > $holdAmount) {
                $error = ['claimed_amount' => "Claimed amount cannot exceed the held escrow ({$holdAmount} tokens)."];
                return;
            }
            $d = RentalDispute::create([
                'rental_id' => $lockedRental->id,
                'raised_by' => $uid,
                'reason' => $reason,
                'claimed_amount' => $claimed,
                'status' => 'open',
            ]);
            $d->events()->create(['actor_id' => $uid, 'action' => 'opened', 'note' => $reason]);
            $lockedRental->update(['status' => 'disputed']);
            AuditLogger::record('dispute.opened', $d);
        });

        if ($abortStatus !== null) {
            abort($abortStatus);
        }
        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return back()->with('success', 'Dispute opened. The escrow is frozen until an admin decides.');
    }

    public function comment(Request $request, RentalDispute $dispute): RedirectResponse
    {
        $u = $request->user();
        $uid = (int) $u->id;
        $isAdmin = $u->isAdmin();
        $v = $request->validate(['note' => ['required', 'string', 'max:255']]);
        $note = trim($v['note']);
        if ($note === '') {
            return back()->withInput()->withErrors(['note' => 'Comment cannot be empty.']);
        }

        $abortStatus = null;
        $error = null;
        DB::transaction(function () use ($dispute, $uid, $isAdmin, $note, &$abortStatus, &$error) {
            $locked = RentalDispute::with('rental.resource')->whereKey($dispute->id)->lockForUpdate()->firstOrFail();
            $r = $locked->rental;
            if (!$r) {
                $abortStatus = 404;
                return;
            }
            $ownerId = $r->resource?->owner_id;
            if (!$isAdmin && (int) $r->borrower_id !== $uid && ($ownerId === null || (int) $ownerId !== $uid)) {
                $abortStatus = 403;
                return;
            }
            if ($locked->status === 'resolved') {
                $error = ['note' => 'This dispute is already resolved.'];
                return;
            }
            $locked->events()->create(['actor_id' => $uid, 'action' => 'comment', 'note' => $note]);
            if ($isAdmin && $locked->status === 'open') {
                $locked->update(['status' => 'under_review']);
                $locked->events()->create(['actor_id' => $uid, 'action' => 'under_review']);
            }
        });

        if ($abortStatus !== null) {
            abort($abortStatus);
        }
        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return back()->with('success', 'Added to the dispute log.');
    }

    public function escrow(Request $request): View
    {
        $u = $request->user();
        $q = EscrowHold::with(['rental.resource', 'payer', 'payee'])->latest()->orderByDesc('id');
        if (!$u->isAdmin()) {
            $uid = (int) $u->id;
            $q->where(fn ($sub) => $sub->where('payer_id', $uid)->orWhere('payee_id', $uid));
        }
        $holds = $q->get();
        $totals = [
            'held' => (int) $holds->where('status', 'held')->sum('amount'),
            'settled' => (int) $holds->where('status', '!=', 'held')->sum('amount'),
        ];
        return view('disputes.escrow', compact('holds', 'totals'));
    }
    // F14: rental-focused deposit hold & release view (Module 2)
    public function deposits(Request $request): View
    {
        $u = $request->user();
        $q = EscrowHold::with(['rental.resource', 'payer', 'payee'])->latest()->orderByDesc('id');
        if (!$u->isAdmin()) {
            $uid = (int) $u->id;
            $q->where(fn ($sub) => $sub->where('payer_id', $uid)->orWhere('payee_id', $uid));
        }

        $all = $q->get();
        $rawStatus = $request->input('status');
        $status = is_string($rawStatus) ? $rawStatus : 'all';

        $holds = match ($status) {
            'held' => $all->where('status', 'held'),
            'released' => $all->where('status', 'released'),
            'disputed' => $all->whereIn('status', ['split', 'forfeited']),
            default => $all,
        };

        $totals = [
            'held_count' => $all->where('status', 'held')->count(),
            'held_total' => (int) $all->where('status', 'held')->sum('amount'),
            'deposit_held' => (int) $all->where('status', 'held')->sum(
                fn ($h) => max(0, (int) $h->amount - (int) ($h->rental?->rental_fee ?? 0))
            ),
            'released_count' => $all->where('status', 'released')->count(),
            'split_count' => $all->whereIn('status', ['split', 'forfeited'])->count(),
        ];

        return view('disputes.deposits', compact('holds', 'totals', 'status'));
    }

    public function arbitration(): View
    {
        $open = RentalDispute::with(['rental.resource.owner', 'rental.borrower', 'rental.escrow', 'rental.inspections', 'events.actor'])
            ->where('status', '!=', 'resolved')
            ->oldest()
            ->orderBy('id')
            ->get();
        $done = RentalDispute::with(['rental.resource', 'rental.borrower'])
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
        return view('disputes.arbitration', compact('open', 'done'));
    }

    public function resolve(Request $request, RentalDispute $dispute): RedirectResponse
    {
        $v = $request->validate([
            'to_owner' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'note' => ['required', 'string', 'min:5', 'max:255'],
        ]);
        $note = trim($v['note']);
        if (mb_strlen($note) < 5) {
            return back()->withInput()->withErrors(['note' => 'Please provide at least 5 characters for the resolution note.']);
        }
        $requestedToOwner = (int) $v['to_owner'];
        $adminId = (int) $request->user()->id;

        $error = null;
        $result = null;
        try {
            $result = DB::transaction(function () use ($dispute, $requestedToOwner, $note, $adminId, &$error) {
                // Lock Rental -> RentalDispute -> EscrowHold to match handover/escrow lock ordering.
                $lockedRental = Rental::with('borrower')->whereKey($dispute->rental_id)->lockForUpdate()->first();
                if (!$lockedRental) {
                    $error = ['to_owner' => 'Rental record is missing for this dispute.'];
                    return null;
                }
                $lockedDispute = RentalDispute::whereKey($dispute->id)->lockForUpdate()->firstOrFail();
                if ($lockedDispute->status === 'resolved') {
                    $error = ['to_owner' => 'This dispute is already resolved.'];
                    return null;
                }
                $lockedHold = EscrowHold::where('rental_id', $lockedRental->id)->lockForUpdate()->first();
                if (!$lockedHold || $lockedHold->status !== 'held') {
                    $error = ['to_owner' => 'No held escrow for this dispute.'];
                    return null;
                }
                $amount = (int) $lockedHold->amount;
                if ($requestedToOwner > $amount) {
                    $error = ['to_owner' => "Amount to owner cannot exceed the held escrow ({$amount} tokens)."];
                    return null;
                }
                $toOwner = $requestedToOwner;
                $toBorrower = $amount - $toOwner;

                EscrowService::split($lockedHold, $toOwner, $toBorrower, $toBorrower === 0 ? 'forfeited' : 'split');
                $lockedDispute->update([
                    'status' => 'resolved',
                    'awarded_to_owner' => max(0, $toOwner - (int) $lockedRental->rental_fee),
                    'refunded_to_borrower' => $toBorrower,
                    'resolution_note' => $note,
                    'resolved_by' => $adminId,
                    'resolved_at' => now(),
                ]);
                $lockedDispute->events()->create([
                    'actor_id' => $adminId,
                    'action' => 'resolved',
                    'note' => "Owner {$toOwner}, borrower {$toBorrower}. {$note}",
                ]);
                $lockedRental->update(['status' => 'closed', 'closed_at' => now()]);
                if ($lockedRental->borrower) {
                    TrustScoreService::recompute($lockedRental->borrower, 'dispute resolved');
                }
                AuditLogger::record('dispute.resolved', $lockedDispute, ['to_owner' => $toOwner, 'to_borrower' => $toBorrower]);
                return [$toOwner, $toBorrower];
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['to_owner' => $e->getMessage()]);
        }

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        [$toOwner, $toBorrower] = $result;
        return back()->with('success', "Dispute resolved: {$toOwner} tokens to owner, {$toBorrower} back to borrower.");
    }
}