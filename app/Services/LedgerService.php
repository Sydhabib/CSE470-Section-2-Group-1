<?php

namespace App\Services;

use App\Models\LedgerAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// F48: internal campus tokens kept with double-entry book-keeping.
// Every transaction has lines; total debit must equal total credit.
// Balance of an account = credits - debits.
class LedgerService
{
    public static function account(string $code, string $name, string $type, ?int $userId = null): LedgerAccount
    {
        try {
            return LedgerAccount::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'user_id' => $userId]
            );
        } catch (UniqueConstraintViolationException) {
            return LedgerAccount::where('code', $code)->firstOrFail();
        }
    }

    public static function wallet(User $user): LedgerAccount
    {
        return self::account('wallet:' . $user->id, $user->name . ' wallet', 'wallet', $user->id);
    }

    public static function treasury(): LedgerAccount
    {
        return self::account('treasury', 'Campus token treasury', 'treasury');
    }

    public static function escrow(): LedgerAccount
    {
        return self::account('escrow', 'Escrow holding account', 'escrow');
    }

    public static function revenue(): LedgerAccount
    {
        return self::account('revenue:fees', 'Penalties and late fees', 'revenue');
    }

    private static function toNonNegativeInt(mixed $value, string $field): int
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw new InvalidArgumentException("Invalid {$field} amount: {$value} cannot be negative.");
            }
            return $value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if (preg_match('/^\d+$/', $trimmed)) {
                $parsed = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($parsed !== false) {
                    return $parsed;
                }
            }
        } elseif (is_float($value) && is_finite($value) && floor($value) === $value && $value >= 0.0 && $value < 9.0e18) {
            return (int) $value;
        }
        throw new InvalidArgumentException("Invalid {$field} amount: must be a non-negative integer.");
    }

    private static function lockedBalance(int $accountId): int
    {
        $rows = DB::table('ledger_entries')
            ->where('ledger_account_id', $accountId)
            ->lockForUpdate()
            ->get(['debit', 'credit']);
        $balance = 0;
        foreach ($rows as $row) {
            $balance += (int) $row->credit - (int) $row->debit;
        }
        return $balance;
    }

    private static function writeTransaction(string $memo, array $normalized, ?string $refType, ?int $refId): LedgerTransaction
    {
        $tx = LedgerTransaction::create([
            'memo' => $memo,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'created_by' => auth()->id(),
        ]);
        foreach ($normalized as [$accountId, $d, $c]) {
            $tx->entries()->create([
                'ledger_account_id' => $accountId,
                'debit' => $d,
                'credit' => $c,
            ]);
        }
        return $tx;
    }

    // lines: [[account, debit, credit], ...]
    public static function post(string $memo, array $lines, ?string $refType = null, ?int $refId = null): LedgerTransaction
    {
        $normalized = [];
        $debit = 0;
        $credit = 0;
        foreach ($lines as $line) {
            if (!is_array($line) || count($line) !== 3) {
                throw new InvalidArgumentException('Each ledger line must contain [account, debit, credit].');
            }
            [$account, $rawDebit, $rawCredit] = array_values($line);
            if (!$account instanceof LedgerAccount || !$account->id) {
                throw new InvalidArgumentException('Each ledger line must reference a saved LedgerAccount.');
            }
            $d = self::toNonNegativeInt($rawDebit, 'debit');
            $c = self::toNonNegativeInt($rawCredit, 'credit');
            if ($d > 0 && $c > 0) {
                throw new InvalidArgumentException('A ledger line cannot contain both a debit and a credit.');
            }
            if ($d === 0 && $c === 0) {
                continue;
            }
            if ($d > PHP_INT_MAX - $debit || $c > PHP_INT_MAX - $credit) {
                throw new InvalidArgumentException('Transaction total exceeds integer limit.');
            }
            $debit += $d;
            $credit += $c;
            $normalized[] = [$account->id, $d, $c];
        }
        if (!$normalized || $debit !== $credit || $debit <= 0) {
            throw new InvalidArgumentException("Unbalanced transaction: debit {$debit} vs credit {$credit}.");
        }

        return DB::transaction(function () use ($memo, $normalized, $refType, $refId) {
            $ids = array_values(array_unique(array_column($normalized, 0)));
            sort($ids);
            $locked = LedgerAccount::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($locked->count() !== count($ids)) {
                throw new InvalidArgumentException('One or more ledger accounts do not exist.');
            }
            return self::writeTransaction($memo, $normalized, $refType, $refId);
        });
    }

    // move tokens from one account to another (one debit line, one credit line)
    public static function transfer(LedgerAccount $from, LedgerAccount $to, int $amount, string $memo, ?string $refType = null, ?int $refId = null, bool $allowNegative = false): ?LedgerTransaction
    {
        if ($amount < 0) {
            throw new InvalidArgumentException("Transfer amount cannot be negative: {$amount}.");
        }
        if ($amount === 0) {
            return null;
        }
        if (!$from->id || !$to->id) {
            throw new InvalidArgumentException('Transfer accounts must exist.');
        }
        if ($from->id === $to->id) {
            return null;
        }

        return DB::transaction(function () use ($from, $to, $amount, $memo, $refType, $refId, $allowNegative) {
            $ids = [$from->id, $to->id];
            sort($ids);
            $locked = LedgerAccount::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockedFrom = $locked->get($from->id);
            $lockedTo = $locked->get($to->id);
            if (!$lockedFrom || !$lockedTo) {
                throw new InvalidArgumentException('One or both ledger accounts do not exist.');
            }
            if (!$allowNegative && $lockedFrom->type === 'wallet') {
                $balance = self::lockedBalance($lockedFrom->id);
                if ($balance < $amount) {
                    throw new InvalidArgumentException("Not enough tokens: {$lockedFrom->name} has {$balance}, needs {$amount}.");
                }
            }
            return self::writeTransaction(
                $memo,
                [[$lockedFrom->id, $amount, 0], [$lockedTo->id, 0, $amount]],
                $refType,
                $refId
            );
        });
    }

    public static function welcome(User $user): void
    {
        $amount = (int) config('campussphere.welcome_tokens');
        if ($amount <= 0) {
            return;
        }
        $wallet = self::wallet($user);
        $treasury = self::treasury();

        DB::transaction(function () use ($wallet, $treasury, $amount, $user) {
            $ids = [$wallet->id, $treasury->id];
            sort($ids);
            $locked = LedgerAccount::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockedWallet = $locked->get($wallet->id);
            $lockedTreasury = $locked->get($treasury->id);
            if (!$lockedWallet || !$lockedTreasury || $lockedWallet->id === $lockedTreasury->id) {
                return;
            }
            $hasEntries = DB::table('ledger_entries')
                ->where('ledger_account_id', $lockedWallet->id)
                ->lockForUpdate()
                ->exists();
            if ($hasEntries) {
                return;
            }
            self::writeTransaction(
                'Welcome tokens',
                [[$lockedTreasury->id, $amount, 0], [$lockedWallet->id, 0, $amount]],
                'user',
                $user->id
            );
        });
    }

    // sum of every debit and credit in the whole book (must be equal)
    public static function trialBalance(): array
    {
        $row = DB::table('ledger_entries')
            ->selectRaw('COALESCE(SUM(debit), 0) as d, COALESCE(SUM(credit), 0) as c')
            ->first();
        $d = (int) ($row->d ?? 0);
        $c = (int) ($row->c ?? 0);
        return ['debit' => $d, 'credit' => $c, 'balanced' => $d === $c];
    }
}