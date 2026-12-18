<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Rental;
use App\Models\RentalDispute;
use App\Models\Resource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EscrowService;
use App\Services\LedgerService;
use App\Services\PhotoHasher;
use App\Services\RentalService;
use App\Services\TrustScoreService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Rental life cycle:
// requested -> approved (owner) -> [pre inspection F9] -> active (handover PIN F12, escrow hold F14)
// -> [post inspection F10, photo compare F11] -> returned (return PIN F12) -> closed (escrow released F14)
// or disputed (F15) -> closed by arbitration (F50)
class RentalController extends Controller
{
    public function index(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $asBorrower = Rental::with(['resource.owner', 'escrow'])
            ->where('borrower_id', $uid)
            ->latest()
            ->orderByDesc('id')
            ->get();
        $asOwner = Rental::with(['resource', 'borrower', 'escrow'])
            ->whereHas('resource', fn ($q) => $q->where('owner_id', $uid))
            ->latest()
            ->orderByDesc('id')
            ->get();
        return view('rentals.index', compact('asBorrower', 'asOwner'));
    }

    public function store(Request $request, Resource $resource): RedirectResponse
    {
        $v = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
        $startDate = Carbon::parse($v['start_date'])->toDateString();
        $endDate = Carbon::parse($v['end_date'])->toDateString();
        if (Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) > 365) {
            return back()->withInput()->withErrors(['end_date' => 'Rental duration cannot exceed 365 days.']);
        }

        $error = null;
        $rental = DB::transaction(function () use ($request, $resource, $startDate, $endDate, &$error) {
            $lockedResource = Resource::whereKey($resource->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedResource->owner_id === (int) $lockedUser->id) {
                $error = ['start_date' => 'You cannot rent your own item.'];
                return null;
            }
            if ((int) $lockedUser->trust_score < 25) {
                $error = ['start_date' => 'Your trust score is too low to rent items (needs 25).'];
                return null;
            }
            if (RentalService::freeUnits($lockedResource, $startDate, $endDate) < 1) {
                $error = ['start_date' => 'No unit is free for every day in that range. Check the calendar.'];
                return null;
            }
            $q = RentalService::quote($lockedResource, $lockedUser, $startDate, $endDate);
            $balance = LedgerService::wallet($lockedUser)->balance();
            if ($balance < $q['total_hold']) {
                $error = ['start_date' => "You need {$q['total_hold']} tokens for fee + deposit, you have {$balance}."];
                return null;
            }
            $created = Rental::create([
                'resource_id' => $lockedResource->id,
                'borrower_id' => $lockedUser->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'days' => $q['days'],
                'rental_fee' => $q['rental_fee'],
                'deposit_amount' => $q['deposit'],
                'status' => 'requested',
            ]);
            AuditLogger::record('rental.requested', $created, $q);
            return $created;
        });

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return redirect()->route('rentals.show', $rental)->with('success', 'Rental requested. The owner will approve it.');
    }

    public function show(Request $request, Rental $rental): View
    {
        $rental->load(['resource.owner', 'borrower', 'inspections.inspector', 'disputes.events.actor', 'escrow']);
        $this->authorizeParty($request, $rental);
        $pre = $rental->inspection('pre');
        $post = $rental->inspection('post');
        $distance = PhotoHasher::distance($pre?->phash, $post?->phash);
        $uid = (int) $request->user()->id;
        $ownerId = $rental->resource?->owner_id;
        $isOwner = $ownerId !== null && (int) $ownerId === $uid;
        $isBorrower = (int) $rental->borrower_id === $uid;
        $messages = Message::with('sender')
            ->where('thread_type', 'rental')
            ->where('thread_id', $rental->id)
            ->orderBy('id')
            ->get();
        return view('rentals.show', compact('rental', 'pre', 'post', 'distance', 'isOwner', 'isBorrower', 'messages'));
    }

    public function decide(Request $request, Rental $rental): RedirectResponse
    {
        $v = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        $uid = (int) $request->user()->id;

        $abortStatus = null;
        $error = null;
        DB::transaction(function () use ($rental, $v, $uid, &$abortStatus, &$error) {
            $lockedResource = Resource::whereKey($rental->resource_id)->lockForUpdate()->first();
            if (!$lockedResource) {
                $abortStatus = 404;
                return;
            }
            $locked = Rental::whereKey($rental->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->resource_id !== (int) $lockedResource->id || (int) $lockedResource->owner_id !== $uid) {
                $abortStatus = 403;
                return;
            }
            if ($locked->status !== 'requested') {
                $error = ['decision' => 'Only requested rentals can be decided.'];
                return;
            }
            if ($v['decision'] === 'approve') {
                $startDate = Carbon::parse($locked->start_date)->toDateString();
                $endDate = Carbon::parse($locked->end_date)->toDateString();
                if (RentalService::freeUnits($lockedResource, $startDate, $endDate, $locked->id) < 1) {
                    $error = ['decision' => 'Another rental took the last unit for these dates.'];
                    return;
                }
                $locked->update([
                    'status' => 'approved',
                    'handover_pin' => RentalService::newPin(),
                    'return_pin' => RentalService::newPin(),
                    'pin_attempts' => 0,
                ]);
            } else {
                $locked->update(['status' => 'rejected']);
            }
            AuditLogger::record('rental.' . $v['decision'] . 'd', $locked);
        });

        if ($abortStatus !== null) {
            abort($abortStatus);
        }
        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', 'Rental ' . $v['decision'] . 'd.');
    }

    public function cancel(Request $request, Rental $rental): RedirectResponse
    {
        $uid = (int) $request->user()->id;
        $abortStatus = null;
        $error = null;

        DB::transaction(function () use ($rental, $uid, &$abortStatus, &$error) {
            $locked = Rental::whereKey($rental->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->borrower_id !== $uid) {
                $abortStatus = 403;
                return;
            }
            if (!in_array($locked->status, ['requested', 'approved'], true)) {
                $error = ['status' => 'Only rentals that have not started can be cancelled.'];
                return;
            }
            $locked->update(['status' => 'cancelled']);
            AuditLogger::record('rental.cancelled', $locked);
        });

        if ($abortStatus !== null) {
            abort($abortStatus);
        }
        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', 'Rental cancelled.');
    }

    // F9 (stage pre, by owner before handover) and F10 (stage post, by owner at return); F11 hashes the photo
    public function inspect(Request $request, Rental $rental): RedirectResponse
    {
        $uid = (int) $request->user()->id;
        $ownerId = $rental->resource?->owner_id;
        abort_unless($ownerId !== null && (int) $ownerId === $uid, 403);

        $conditions = array_merge(array_keys((array) config('campussphere.conditions', [])), ['damaged']);
        $v = $request->validate([
            'stage' => ['required', 'in:pre,post'],
            'checks' => ['nullable', 'array'],
            'overall_condition' => ['required', Rule::in($conditions)],
            'notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['required', 'image', 'max:6144'],
            'client_ahash' => ['nullable', 'regex:/^[0-9a-f]{16}$/'],
        ]);

        $need = $v['stage'] === 'pre' ? 'approved' : 'active';
        if ($rental->status !== $need) {
            return back()->withErrors(['stage' => "A {$v['stage']}-rental inspection needs the rental to be {$need}."]);
        }
        if ($rental->inspections()->where('stage', $v['stage'])->exists()) {
            return back()->withErrors(['stage' => 'This inspection is already recorded and cannot be changed.']);
        }

        $rawChecks = is_array($v['checks'] ?? null) ? $v['checks'] : [];
        $checklist = [];
        foreach ((array) config('campussphere.inspection_checklist', []) as $key => $label) {
            $val = $rawChecks[$key] ?? false;
            $checklist[$key] = is_scalar($val) && filter_var($val, FILTER_VALIDATE_BOOLEAN);
        }

        $file = $request->file('photo');
        $realPath = $file->getRealPath();
        $sha = $realPath ? PhotoHasher::sha256($realPath) : '';
        if (!$realPath || !$sha) {
            return back()->withErrors(['photo' => 'Could not read the uploaded photo. Please try again.']);
        }
        $ahash = PhotoHasher::averageHash($realPath) ?? ($v['client_ahash'] ?? null);
        $path = $file->store('inspections', 'public');
        if (!$path) {
            return back()->withErrors(['photo' => 'Failed to store the inspection photo. Please try again.']);
        }

        $abortStatus = null;
        $error = null;
        $msg = null;
        try {
            $msg = DB::transaction(function () use ($rental, $uid, $v, $need, $checklist, $path, $sha, $ahash, &$abortStatus, &$error) {
                $locked = Rental::with('resource')->whereKey($rental->id)->lockForUpdate()->firstOrFail();
                if (!$locked->resource || (int) $locked->resource->owner_id !== $uid) {
                    $abortStatus = 403;
                    return null;
                }
                if ($locked->status !== $need) {
                    $error = ['stage' => "A {$v['stage']}-rental inspection needs the rental to be {$need}."];
                    return null;
                }
                if ($locked->inspections()->where('stage', $v['stage'])->lockForUpdate()->exists()) {
                    $error = ['stage' => 'This inspection is already recorded and cannot be changed.'];
                    return null;
                }
                $locked->inspections()->create([
                    'stage' => $v['stage'],
                    'inspector_id' => $uid,
                    'checklist' => $checklist,
                    'overall_condition' => $v['overall_condition'],
                    'notes' => $v['notes'] ?? null,
                    'photo_path' => $path,
                    'sha256' => $sha,
                    'phash' => $ahash,
                ]);
                AuditLogger::record('rental.inspection_' . $v['stage'], $locked, ['sha256' => $sha, 'ahash' => $ahash]);
                $message = ucfirst($v['stage']) . '-rental inspection saved (SHA-256 ' . substr($sha, 0, 12) . '...).';
                if ($v['stage'] === 'post') {
                    $pre = $locked->inspections()->where('stage', 'pre')->first();
                    $d = PhotoHasher::distance($pre?->phash, $ahash);
                    $message .= ' Photo check: ' . PhotoHasher::verdict($d) . ($d !== null ? " (distance {$d}/64)." : '.');
                }
                return $message;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if ($abortStatus !== null) {
            Storage::disk('public')->delete($path);
            abort($abortStatus);
        }
        if ($error !== null) {
            Storage::disk('public')->delete($path);
            return back()->withErrors($error);
        }
        return back()->with('success', $msg);
    }

    // F12: the receiver of the item tells the giver the PIN; the giver types it in
    public function handover(Request $request, Rental $rental): RedirectResponse
    {
        $v = $request->validate(['pin' => ['required', 'digits:4']]);
        $uid = (int) $request->user()->id;
        $inputPin = (string) $v['pin'];

        $abortStatus = null;
        $error = null;
        try {
            $msg = DB::transaction(function () use ($rental, $uid, $inputPin, &$abortStatus, &$error) {
                $locked = Rental::with(['resource.owner', 'borrower', 'escrow'])
                    ->whereKey($rental->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status === 'approved') {
                    if (!$locked->resource || (int) $locked->resource->owner_id !== $uid) {
                        $abortStatus = 403;
                        return null;
                    }
                    if (!$locked->inspections()->where('stage', 'pre')->exists()) {
                        $error = ['pin' => 'Record the pre-rental inspection first (F9).'];
                        return null;
                    }
                    $field = 'handover_pin';
                } elseif ($locked->status === 'active') {
                    if ((int) $locked->borrower_id !== $uid) {
                        $abortStatus = 403;
                        return null;
                    }
                    if (!$locked->inspections()->where('stage', 'post')->exists()) {
                        $error = ['pin' => 'The owner must record the return inspection first (F10).'];
                        return null;
                    }
                    $field = 'return_pin';
                } else {
                    $error = ['pin' => 'No handover is due for this rental.'];
                    return null;
                }

                if ((int) $locked->pin_attempts >= 5) {
                    $error = ['pin' => 'Too many wrong PINs. Ask an admin to reset the handover.'];
                    return null;
                }
                $expectedPin = (string) ($locked->$field ?? '');
                if ($expectedPin === '') {
                    $error = ['pin' => 'Handover PIN is not available. Ask an admin to reset the handover.'];
                    return null;
                }
                if (!hash_equals($expectedPin, $inputPin)) {
                    $locked->increment('pin_attempts');
                    $attempts = (int) $locked->pin_attempts;
                    AuditLogger::record('rental.pin_failed', $locked, ['attempt' => $attempts]);
                    $error = ['pin' => 'Wrong PIN (' . max(0, 5 - $attempts) . ' tries left).'];
                    return null;
                }

                if ($field === 'handover_pin') {
                    EscrowService::holdForRental($locked);
                    $locked->update(['status' => 'active', 'handed_over_at' => now(), 'pin_attempts' => 0]);
                    AuditLogger::record('rental.handed_over', $locked);
                    return 'Handover verified. Fee and deposit are now held in escrow.';
                }

                $locked->update(['status' => 'returned', 'returned_at' => now(), 'pin_attempts' => 0]);
                AuditLogger::record('rental.returned', $locked);
                return $this->settleIfClean($locked);
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['pin' => $e->getMessage()]);
        }

        if ($abortStatus !== null) {
            abort($abortStatus);
        }
        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', $msg);
    }

    public function resetPins(Rental $rental): RedirectResponse
    {
        $error = null;
        DB::transaction(function () use ($rental, &$error) {
            $locked = Rental::whereKey($rental->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, ['approved', 'active'], true)) {
                $error = ['pin' => "Cannot reset PINs while rental status is {$locked->status}."];
                return;
            }
            $data = ['pin_attempts' => 0, 'return_pin' => RentalService::newPin()];
            if ($locked->status === 'approved') {
                $data['handover_pin'] = RentalService::newPin();
            }
            $locked->update($data);
            AuditLogger::record('rental.pins_reset', $locked);
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', 'PINs reset.');
    }

    // F14: automatic release when the return inspection shows no damage (called inside handover transaction)
    private function settleIfClean(Rental $rental): string
    {
        $post = $rental->inspections()->where('stage', 'post')->first();
        $pre = $rental->inspections()->where('stage', 'pre')->first();
        $d = PhotoHasher::distance($pre?->phash, $post?->phash);
        $allChecks = $post && is_array($post->checklist) && !in_array(false, $post->checklist, true);
        $clean = $allChecks && $post->overall_condition !== 'damaged' && ($d === null || $d <= 12);

        if ($clean) {
            if (!$rental->escrow) {
                throw new \InvalidArgumentException('Escrow record is missing for this rental. Contact an admin.');
            }
            EscrowService::releaseNormally($rental->escrow);
            $rental->update(['status' => 'closed', 'closed_at' => now()]);
            if ($rental->borrower) {
                TrustScoreService::recompute($rental->borrower, 'rental closed clean');
            }
            if ($rental->resource?->owner) {
                TrustScoreService::recompute($rental->resource->owner, 'rental closed clean');
            }
            return 'Return verified and inspection is clean: fee paid to owner, deposit released to borrower.';
        }

        $dispute = RentalDispute::create([
            'rental_id' => $rental->id,
            'raised_by' => $rental->resource?->owner_id ?? $rental->borrower_id,
            'reason' => 'Automatic: return inspection found a problem (' . PhotoHasher::verdict($d) . ', condition ' . ($post?->overall_condition ?? 'unknown') . ').',
            'claimed_amount' => $rental->deposit_amount,
        ]);
        $dispute->events()->create(['action' => 'opened', 'note' => 'Opened by the system after the return inspection.']);
        $rental->update(['status' => 'disputed']);
        AuditLogger::record('dispute.opened', $dispute);
        return 'Item returned, but the inspection found a problem. Escrow stays on hold and a dispute was opened for arbitration.';
    }
    // F9: dedicated overview for pre-rental checklists & photos
    public function preRental(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $rentals = $this->scopedRentalsQuery($request)->get();
        $checklistLabels = (array) config('campussphere.inspection_checklist', []);

        $pending = $rentals->filter(
            fn (Rental $r) => $r->status === 'approved' && $r->inspection('pre') === null
        )->values();
        $recorded = $rentals->filter(
            fn (Rental $r) => $r->inspection('pre') !== null
        )->values();

        return view('rentals.pre_rental', compact('pending', 'recorded', 'checklistLabels', 'isAdmin'));
    }

    // F10: dedicated overview for post-rental return inspections
    public function returns(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $rentals = $this->scopedRentalsQuery($request)->get();
        $checklistLabels = (array) config('campussphere.inspection_checklist', []);

        $pending = $rentals->filter(
            fn (Rental $r) => $r->status === 'active' && $r->inspection('post') === null
        )->values();
        $recorded = $rentals->filter(
            fn (Rental $r) => $r->inspection('post') !== null
        )->values();

        return view('rentals.returns', compact('pending', 'recorded', 'checklistLabels', 'isAdmin'));
    }

    // F11: dedicated SHA-256 integrity & aHash comparison ledger
    public function hashes(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $rentals = $this->scopedRentalsQuery($request)->get();
        $disk = Storage::disk('public');

        $records = collect();
        $comparisons = collect();

        foreach ($rentals as $r) {
            if ($r->inspections->isEmpty()) {
                continue;
            }
            $pre = $r->inspection('pre');
            $post = $r->inspection('post');

            foreach (['pre', 'post'] as $stage) {
                $insp = $r->inspection($stage);
                if (!$insp) {
                    continue;
                }
                $integrity = 'no_file';
                if (is_string($insp->photo_path) && $insp->photo_path !== '') {
                    if (!$disk->exists($insp->photo_path)) {
                        $integrity = 'missing';
                    } else {
                        $fullPath = $disk->path($insp->photo_path);
                        $actual = (is_file($fullPath) && is_readable($fullPath))
                            ? hash_file('sha256', $fullPath)
                            : false;
                        if (!is_string($actual) || !is_string($insp->sha256) || $insp->sha256 === '') {
                            $integrity = 'unreadable';
                        } else {
                            $integrity = hash_equals(strtolower($insp->sha256), strtolower($actual))
                                ? 'verified'
                                : 'mismatch';
                        }
                    }
                }
                $records->push([
                    'rental' => $r,
                    'inspection' => $insp,
                    'integrity' => $integrity,
                ]);
            }

            if ($pre && $post) {
                $distance = PhotoHasher::distance($pre->phash, $post->phash);
                $comparisons->push([
                    'rental' => $r,
                    'pre' => $pre,
                    'post' => $post,
                    'distance' => $distance,
                    'verdict' => PhotoHasher::verdict($distance),
                ]);
            }
        }

        return view('rentals.hashes', compact('records', 'comparisons', 'isAdmin'));
    }

    // F12: dedicated 4-digit PIN handshake tracker (keeps PINs strictly private to their owner/borrower)
    public function pinHandover(Request $request): View
    {
        $uid = (int) $request->user()->id;
        $isAdmin = $request->user()->isAdmin();
        $rentals = $this->scopedRentalsQuery($request)
            ->whereIn('status', ['approved', 'active'])
            ->get();

        $awaitingPickup = $rentals->where('status', 'approved')->values();
        $awaitingReturn = $rentals->where('status', 'active')->values();
        $lockedCount = $rentals->where('pin_attempts', '>=', 5)->count();

        return view('rentals.pin', compact('awaitingPickup', 'awaitingReturn', 'lockedCount', 'uid', 'isAdmin'));
    }

    private function scopedRentalsQuery(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $user = $request->user();
        $q = Rental::with(['resource.owner', 'borrower', 'inspections.inspector', 'escrow']);
        if (!$user->isAdmin()) {
            $uid = (int) $user->id;
            $q->where(fn ($w) => $w
                ->where('borrower_id', $uid)
                ->orWhereHas('resource', fn ($r) => $r->where('owner_id', $uid)));
        }
        return $q->latest()->orderByDesc('id');
    }

    private function authorizeParty(Request $request, Rental $rental): void
    {
        $u = $request->user();
        $ownerId = $rental->resource?->owner_id;
        abort_unless(
            $u->isAdmin() || (int) $rental->borrower_id === (int) $u->id || ($ownerId !== null && (int) $ownerId === (int) $u->id),
            403
        );
    }
}