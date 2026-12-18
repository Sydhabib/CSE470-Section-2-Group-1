<?php

namespace App\Services;

use App\Models\Rental;
use App\Models\Resource;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use DateTimeInterface;

class RentalService
{
    // statuses that keep a unit busy for its dates
    public const HOLDING = ['approved', 'active', 'disputed'];

    // F8: fee and deposit for a date range
    public static function quote(Resource $resource, User $borrower, string $start, string $end): array
    {
        $startStr = Carbon::parse($start)->toDateString();
        $endStr = Carbon::parse($end)->toDateString();
        $startUtc = Carbon::createFromFormat('Y-m-d', $startStr, 'UTC')->startOfDay();
        $endUtc = Carbon::createFromFormat('Y-m-d', $endStr, 'UTC')->startOfDay();
        if ($endUtc->lt($startUtc)) {
            throw new \InvalidArgumentException('End date cannot be before start date.');
        }

        $days = (int) $startUtc->diffInDays($endUtc) + 1;
        $dailyFee = max(0, (int) $resource->daily_fee);
        $itemValue = max(0, (int) $resource->item_value);
        $fee = $dailyFee * $days;
        $discount = $days >= 7 ? min($fee, (int) round($fee * 0.10)) : 0; // weekly discount
        $rentalFee = max(0, $fee - $discount);

        $conditions = config('campussphere.conditions', []);
        $factor = is_array($conditions) ? (float) ($conditions[$resource->condition] ?? 1.0) : 1.0;
        $multiplier = max(0.0, (float) TrustScoreService::depositMultiplier((float) $borrower->trust_score));
        $deposit = max(0, (int) round($itemValue * 0.5 * $factor * $multiplier));

        return [
            'days' => $days,
            'base_fee' => $fee,
            'discount' => $discount,
            'rental_fee' => $rentalFee,
            'deposit' => $deposit,
            'condition_factor' => $factor,
            'trust_multiplier' => $multiplier,
            'total_hold' => $rentalFee + $deposit,
        ];
    }

    // F7 / F13: free units for every day in the range (the minimum is what can be booked)
    public static function freeUnits(Resource $resource, string $start, string $end, ?int $ignoreRentalId = null): int
    {
        $qty = max(0, (int) $resource->quantity);
        if ($qty <= 0) {
            return 0;
        }
        $startStr = Carbon::parse($start)->toDateString();
        $endStr = Carbon::parse($end)->toDateString();
        if ($endStr < $startStr) {
            return 0;
        }

        $rentals = Rental::where('resource_id', $resource->id)
            ->whereIn('status', self::HOLDING)
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->when($ignoreRentalId !== null, fn ($q) => $q->where('id', '!=', $ignoreRentalId))
            ->get(['start_date', 'end_date']);

        $deltas = [];
        foreach ($rentals as $r) {
            $rStart = self::toDateStr($r->start_date);
            $rEnd = self::toDateStr($r->end_date);
            if ($rStart === '' || $rEnd === '' || $rEnd < $rStart) {
                continue;
            }
            $from = $rStart > $startStr ? $rStart : $startStr;
            $to = $rEnd < $endStr ? $rEnd : $endStr;
            if ($from > $to) {
                continue;
            }
            $deltas[$from] = ($deltas[$from] ?? 0) + 1;
            $after = Carbon::createFromFormat('Y-m-d', $to, 'UTC')->startOfDay()->addDay()->toDateString();
            if ($after <= $endStr) {
                $deltas[$after] = ($deltas[$after] ?? 0) - 1;
            }
        }

        ksort($deltas);
        $busy = 0;
        $maxBusy = 0;
        foreach ($deltas as $change) {
            $busy += $change;
            if ($busy > $maxBusy) {
                $maxBusy = $busy;
            }
        }
        return max(0, $qty - $maxBusy);
    }

    // F7: units free today
    public static function stockNow(Resource $resource): int
    {
        $today = now()->toDateString();
        return self::freeUnits($resource, $today, $today);
    }

    // F13: month grid, day => free units
    public static function calendar(Resource $resource, Carbon $month): array
    {
        $qty = max(0, (int) $resource->quantity);
        $startDate = $month->copy()->startOfMonth()->startOfDay();
        $endDate = $month->copy()->endOfMonth()->startOfDay();
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $ranges = [];
        if ($qty > 0) {
            $rentals = Rental::where('resource_id', $resource->id)
                ->whereIn('status', self::HOLDING)
                ->whereDate('start_date', '<=', $endStr)
                ->whereDate('end_date', '>=', $startStr)
                ->get(['start_date', 'end_date']);
            foreach ($rentals as $r) {
                $rStart = self::toDateStr($r->start_date);
                $rEnd = self::toDateStr($r->end_date);
                if ($rStart !== '' && $rEnd !== '' && $rEnd >= $rStart) {
                    $ranges[] = [$rStart, $rEnd];
                }
            }
        }

        $days = [];
        foreach (CarbonPeriod::create($startDate, '1 day', $endDate) as $day) {
            $dayStr = $day->toDateString();
            $busy = 0;
            foreach ($ranges as [$rStart, $rEnd]) {
                if ($rStart <= $dayStr && $rEnd >= $dayStr) {
                    $busy++;
                }
            }
            $days[$dayStr] = max(0, $qty - $busy);
        }
        return $days;
    }

    public static function newPin(?string $exclude = null): string
    {
        do {
            $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while ($exclude !== null && hash_equals($exclude, $pin));
        return $pin;
    }

    private static function toDateStr(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            return strlen($trimmed) >= 10 ? substr($trimmed, 0, 10) : '';
        }
        return '';
    }
}