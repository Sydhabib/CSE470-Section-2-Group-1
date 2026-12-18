<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use App\Services\TrustScoreService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F38 AV lending logger, F39 overdue penalty engine
class AssetController extends Controller
{
    public const GRACE_HOURS = 2;

    // F39: no fee inside the grace period; then the daily fee for every started day late,
    // doubled after 7 days late; never more than the replacement value.
    public static function lateFee(AssetLoan $loan, ?Carbon $at = null): array
    {
        $at ??= $loan->returned_at ?? now();
        $lateHours = $loan->due_at->diffInHours($at, false);
        if ($lateHours <= self::GRACE_HOURS) {
            return ['days' => 0, 'fee' => 0, 'capped' => false];
        }
        $days = (int) ceil(($lateHours - self::GRACE_HOURS) / 24);
        $rate = $loan->asset->daily_late_fee;
        $fee = min(7, $days) * $rate + max(0, $days - 7) * $rate * 2;
        $cap = $loan->asset->replacement_value ?: PHP_INT_MAX;
        return ['days' => $days, 'fee' => min($fee, $cap), 'capped' => $fee > $cap];
    }

    public function index(): View
    {
        $assets = Asset::with(['loans' => fn ($q) => $q->whereNull('returned_at')->with('borrower')])->orderBy('category')->orderBy('asset_tag')->get();
        $loans = AssetLoan::with(['asset', 'borrower'])->latest('issued_at')->limit(30)->get();
        $users = User::where('is_suspended', false)->orderBy('name')->get();
        return view('facilities.assets', compact('assets', 'loans', 'users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate(['asset_tag' => ['required', 'string', 'max:30', 'unique:assets,asset_tag'], 'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:30'], 'daily_late_fee' => ['required', 'integer', 'min:0'], 'replacement_value' => ['required', 'integer', 'min:0']]);
        Asset::create($v);
        return back()->with('success', 'Asset registered.');
    }

    public function issue(Request $request, Asset $asset): RedirectResponse
    {
        $v = $request->validate(['borrower_id' => ['required', 'exists:users,id'], 'due_at' => ['required', 'date', 'after:now']]);
        if ($asset->status !== 'available') {
            return back()->withErrors(['borrower_id' => "{$asset->asset_tag} is {$asset->status}."]);
        }
        $borrower = User::find($v['borrower_id']);
        $overdue = AssetLoan::where('borrower_id', $borrower->id)->whereNull('returned_at')->where('due_at', '<', now())->exists();
        if ($overdue) {
            return back()->withErrors(['borrower_id' => "{$borrower->name} has an overdue item and cannot borrow more."]);
        }
        $loan = AssetLoan::create(['asset_id' => $asset->id, 'borrower_id' => $borrower->id, 'issued_by' => $request->user()->id, 'issued_at' => now(), 'due_at' => $v['due_at']]);
        $asset->update(['status' => 'on_loan']);
        AuditLogger::record('asset.issued', $loan);
        return back()->with('success', "{$asset->name} issued to {$borrower->name}.");
    }

    public function receive(Request $request, AssetLoan $loan): RedirectResponse
    {
        $v = $request->validate(['return_condition' => ['required', 'in:good,minor_damage,damaged']]);
        if ($loan->returned_at) {
            return back()->withErrors(['return_condition' => 'Already returned.']);
        }
        $loan->returned_at = now();
        $calc = self::lateFee($loan);
        $loan->update(['returned_at' => $loan->returned_at, 'return_condition' => $v['return_condition'], 'late_fee' => $calc['fee']]);
        $loan->asset->update(['status' => $v['return_condition'] === 'damaged' ? 'maintenance' : 'available']);
        $msg = "{$loan->asset->name} received.";
        if ($calc['fee'] > 0) {
            LedgerService::transfer(LedgerService::wallet($loan->borrower), LedgerService::revenue(), $calc['fee'], "Late fee for {$loan->asset->asset_tag}", 'asset_loan', $loan->id, true);
            $loan->update(['fee_charged' => true]);
            TrustScoreService::recompute($loan->borrower, 'late return');
            $msg .= " {$calc['days']} day(s) late: {$calc['fee']} tokens charged" . ($calc['capped'] ? ' (capped at replacement value)' : '') . '.';
        }
        AuditLogger::record('asset.received', $loan, $calc);
        return back()->with('success', $msg);
    }

    public function overdue(): View
    {
        $open = AssetLoan::with(['asset', 'borrower'])->whereNull('returned_at')->orderBy('due_at')->get()
            ->map(function ($l) { $l->calc = self::lateFee($l); return $l; });
        $charged = AssetLoan::with(['asset', 'borrower'])->where('late_fee', '>', 0)->latest('returned_at')->get();
        return view('facilities.overdue', compact('open', 'charged'));
    }
}
