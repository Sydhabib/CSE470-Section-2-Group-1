<?php

namespace App\Services;

use App\Models\EscrowHold;
use App\Models\Rental;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// F14 + F49: the rental deposit (and fee) leaves the borrower's wallet into escrow
// when the handover PIN is confirmed, and is released after the return inspection.
class EscrowService
{
    public static function holdForRental(Rental $rental): EscrowHold
    {
        try {
            return DB::transaction(function () use ($rental) {
                $lockedRental = Rental::with(['borrower', 'resource.owner'])
                    ->whereKey($rental->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (EscrowHold::where('rental_id', $lockedRental->id)->lockForUpdate()->exists()) {
                    throw new \InvalidArgumentException("Escrow is already held for rental #{$lockedRental->id}.");
                }

                $borrower = $lockedRental->borrower;
                $owner = $lockedRental->resource?->owner;
                if (!$borrower || !$owner) {
                    throw new \InvalidArgumentException("Rental #{$lockedRental->id} is missing a borrower or owner account.");
                }
                if ((int) $borrower->id === (int) $owner->id) {
                    throw new \InvalidArgumentException('Borrower and owner cannot be the same account.');
                }

                $deposit = (int) $lockedRental->deposit_amount;
                $fee = (int) $lockedRental->rental_fee;
                if ($deposit < 0 || $fee < 0) {
                    throw new \InvalidArgumentException('Deposit and rental fee cannot be negative.');
                }
                $amount = $deposit + $fee;
                if ($amount <= 0) {
                    throw new \InvalidArgumentException('Escrow hold amount must be greater than zero.');
                }

                LedgerService::transfer(
                    LedgerService::wallet($borrower),
                    LedgerService::escrow(),
                    $amount,
                    "Escrow hold for rental #{$lockedRental->id}",
                    'rental',
                    $lockedRental->id
                );

                $hold = EscrowHold::create([
                    'rental_id' => $lockedRental->id,
                    'payer_id' => $borrower->id,
                    'payee_id' => $owner->id,
                    'amount' => $amount,
                    'purpose' => 'deposit+fee',
                    'status' => 'held',
                ]);
                AuditLogger::record('escrow.hold', $hold, ['amount' => $amount]);
                return $hold;
            });
        } catch (UniqueConstraintViolationException) {
            throw new \InvalidArgumentException("Escrow is already held for rental #{$rental->id}.");
        }
    }

    // owner gets the rental fee, borrower gets the deposit back
    public static function releaseNormally(EscrowHold $hold): void
    {
        DB::transaction(function () use ($hold) {
            // Lock Rental before EscrowHold to match handover/dispute lock ordering.
            $lockedRental = null;
            if ($hold->rental_id !== null) {
                $lockedRental = Rental::whereKey($hold->rental_id)->lockForUpdate()->first();
            }
            $lockedHold = EscrowHold::whereKey($hold->id)->lockForUpdate()->firstOrFail();
            if ($lockedHold->rental_id !== null && !$lockedRental) {
                $lockedRental = Rental::whereKey($lockedHold->rental_id)->lockForUpdate()->first();
            }
            if (!$lockedRental) {
                throw new \InvalidArgumentException("Rental record is missing for escrow #{$lockedHold->id}.");
            }

            $fee = (int) $lockedRental->rental_fee;
            $amount = (int) $lockedHold->amount;
            if ($fee < 0 || $fee > $amount) {
                throw new \InvalidArgumentException("Invalid rental fee ({$fee}) for escrow amount ({$amount}).");
            }

            self::split($lockedHold, $fee, $amount - $fee, 'released');
            $hold->setRawAttributes($lockedHold->getAttributes(), true);
        });
    }

    // used by the clean release and by the arbitration panel (F50)
    public static function split(EscrowHold $hold, int $toPayee, int $toPayer, string $status = 'split'): void
    {
        $status = trim($status);
        if ($status === '' || $status === 'held' || !preg_match('/^[a-z][a-z0-9_]*$/', $status)) {
            throw new \InvalidArgumentException('Invalid escrow settlement status.');
        }

        DB::transaction(function () use ($hold, $toPayee, $toPayer, $status) {
            $locked = EscrowHold::with(['payee', 'payer'])
                ->whereKey($hold->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'held') {
                throw new \InvalidArgumentException('This escrow is already settled.');
            }
            $amount = (int) $locked->amount;
            if ($amount <= 0) {
                throw new \InvalidArgumentException('Escrow amount must be greater than zero.');
            }
            if ($toPayee < 0 || $toPayer < 0 || $toPayee + $toPayer !== $amount) {
                throw new \InvalidArgumentException("The split must add up to {$amount} tokens.");
            }
            if ($toPayee > 0 && !$locked->payee) {
                throw new \InvalidArgumentException("Payee account is missing for escrow #{$locked->id}.");
            }
            if ($toPayer > 0 && !$locked->payer) {
                throw new \InvalidArgumentException("Payer account is missing for escrow #{$locked->id}.");
            }

            $lines = [[LedgerService::escrow(), $amount, 0]];
            if ($toPayee > 0) {
                $lines[] = [LedgerService::wallet($locked->payee), 0, $toPayee];
            }
            if ($toPayer > 0) {
                $lines[] = [LedgerService::wallet($locked->payer), 0, $toPayer];
            }
            LedgerService::post("Escrow #{$locked->id} settled ({$status})", $lines, 'escrow', $locked->id);
            $locked->update(['status' => $status, 'settled_at' => now()]);
            AuditLogger::record('escrow.' . $status, $locked, ['to_owner' => $toPayee, 'to_borrower' => $toPayer]);

            $hold->setRawAttributes($locked->getAttributes(), true);
        });
    }
}