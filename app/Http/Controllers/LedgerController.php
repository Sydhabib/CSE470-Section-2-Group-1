<?php

namespace App\Http\Controllers;

use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// F48: wallet, statement, peer transfer, admin view of the whole book
class LedgerController extends Controller
{
    public function wallet(Request $request): View
    {
        $u = $request->user();
        $wallet = LedgerService::wallet($u);
        $entries = LedgerEntry::with('transaction')->where('ledger_account_id', $wallet->id)->latest('id')->limit(40)->get();
        $users = User::where('id', '!=', $u->id)->where('is_suspended', false)->orderBy('name')->orderBy('id')->get();
        $book = null;
        if ($u->isAdmin()) {
            $book = [
                'trial' => LedgerService::trialBalance(),
                'accounts' => LedgerAccount::orderBy('type')->orderBy('id')->get()->map(fn ($a) => ['a' => $a, 'balance' => $a->balance()]),
                'recent' => LedgerTransaction::with('entries.account')->latest('id')->limit(15)->get(),
            ];
        }
        return view('governance.wallet', compact('wallet', 'entries', 'users', 'book'));
    }

    public function transfer(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'to' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'memo' => ['required', 'string', 'max:100'],
        ]);
        $senderId = (int) $request->user()->id;
        $toId = (int) $v['to'];
        $amount = (int) $v['amount'];
        $memo = trim($v['memo']);

        if ($toId === $senderId) {
            return back()->withInput()->withErrors(['to' => 'You cannot transfer tokens to yourself.']);
        }

        $error = null;
        $toName = null;
        try {
            DB::transaction(function () use ($senderId, $toId, $amount, $memo, &$error, &$toName) {
                // Lock both users in ascending ID order to avoid deadlocks on concurrent A->B / B->A transfers.
                $ids = [$senderId, $toId];
                sort($ids);
                $locked = User::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $sender = $locked->get($senderId);
                $to = $locked->get($toId);

                if (!$sender || $sender->is_suspended) {
                    $error = ['amount' => 'Your account cannot send transfers right now.'];
                    return;
                }
                if (!$to) {
                    $error = ['to' => 'Recipient account not found.'];
                    return;
                }
                if ($to->is_suspended) {
                    $error = ['to' => 'You cannot transfer tokens to a suspended account.'];
                    return;
                }

                $desc = mb_substr("Transfer to {$to->name}: {$memo}", 0, 255);
                $tx = LedgerService::transfer(LedgerService::wallet($sender), LedgerService::wallet($to), $amount, $desc, 'transfer');
                AuditLogger::record('ledger.transfer', $tx, ['amount' => $amount, 'to' => (int) $to->id]);
                $toName = $to->name;
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return back()->with('success', "Sent {$amount} tokens to {$toName}.");
    }

    public function grant(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'to' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
            'memo' => ['required', 'string', 'max:100'],
        ]);
        $toId = (int) $v['to'];
        $amount = (int) $v['amount'];
        $memo = trim($v['memo']);

        $error = null;
        $toName = null;
        try {
            DB::transaction(function () use ($toId, $amount, $memo, &$error, &$toName) {
                $to = User::whereKey($toId)->lockForUpdate()->first();
                if (!$to) {
                    $error = ['to' => 'Recipient account not found.'];
                    return;
                }

                $desc = mb_substr("Treasury grant: {$memo}", 0, 255);
                $tx = LedgerService::transfer(LedgerService::treasury(), LedgerService::wallet($to), $amount, $desc, 'grant');
                AuditLogger::record('ledger.grant', $tx, ['amount' => $amount, 'to' => (int) $to->id]);
                $toName = $to->name;
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return back()->with('success', "Granted {$amount} tokens to {$toName}.");
    }
}