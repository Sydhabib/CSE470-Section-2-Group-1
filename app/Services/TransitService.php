<?php

namespace App\Services;

use App\Models\DriverShift;
use App\Models\ShuttleRoute;
use App\Models\TransitAlert;
use App\Models\Vehicle;
use Carbon\Carbon;

class TransitService
{
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt(max(0.0, $a))));
    }

    // F44: ETA for every stop still ahead of a vehicle.
    // Find the stop the vehicle is heading to (the next stop after the closest one, unless the closest is still ahead),
    // add up road distance stop by stop, divide by speed (live GPS speed if moving, else the route average),
    // add 1 minute dwell per stop and the minutes of any active delay alert.
    public static function etas(Vehicle $vehicle): array
    {
        $route = $vehicle->route;
        if (!$route || $vehicle->lat === null || $vehicle->lng === null) {
            return [];
        }
        $stops = $route->stops->sortBy('seq')->values();
        if ($stops->isEmpty()) {
            return [];
        }
        $vLat = (float) $vehicle->lat;
        $vLng = (float) $vehicle->lng;
        $closest = 0;
        $best = INF;
        foreach ($stops as $i => $s) {
            $d = self::haversineKm($vLat, $vLng, (float) $s->lat, (float) $s->lng);
            if ($d < $best) {
                $best = $d;
                $closest = $i;
            }
        }
        $next = $closest;
        if ($closest < $stops->count() - 1) {
            $a = $stops[$closest];
            $b = $stops[$closest + 1];
            // if the vehicle is closer to the next stop than the closest stop is, it already passed the closest one
            if (self::haversineKm($vLat, $vLng, (float) $b->lat, (float) $b->lng) < self::haversineKm((float) $a->lat, (float) $a->lng, (float) $b->lat, (float) $b->lng)) {
                $next = $closest + 1;
            }
        }
        $fallbackSpeed = ($route->avg_speed_kmh !== null && $route->avg_speed_kmh > 0) ? (float) $route->avg_speed_kmh : 20.0;
        $speed = ($vehicle->speed_kmh !== null && $vehicle->speed_kmh > 5) ? (float) $vehicle->speed_kmh : $fallbackSpeed;
        $delay = self::activeDelay($route->id, $vehicle->id);
        $now = now();
        $km = 0.0;
        $prevLat = $vLat;
        $prevLng = $vLng;
        $out = [];
        for ($i = $next, $n = 0; $i < $stops->count(); $i++, $n++) {
            $s = $stops[$i];
            $sLat = (float) $s->lat;
            $sLng = (float) $s->lng;
            $km += self::haversineKm($prevLat, $prevLng, $sLat, $sLng) * 1.3; // roads are ~30% longer than straight lines
            $min = (int) ceil($km / $speed * 60 + $n + $delay);
            $out[] = ['stop' => $s->name, 'seq' => $s->seq, 'km' => round($km, 2), 'minutes' => $min, 'at' => $now->copy()->addMinutes($min)->format('H:i')];
            $prevLat = $sLat;
            $prevLng = $sLng;
        }
        return $out;
    }

    public static function activeDelay(int $routeId, ?int $vehicleId = null): int
    {
        return max(0, (int) TransitAlert::where('is_active', true)
            ->where('type', 'delay')
            ->where(function ($q) use ($routeId, $vehicleId) {
                $q->where('shuttle_route_id', $routeId)
                    ->orWhere(function ($global) {
                        $global->whereNull('shuttle_route_id')
                            ->whereNull('vehicle_id');
                    });
                if ($vehicleId !== null) {
                    $q->orWhere('vehicle_id', $vehicleId);
                }
            })
            ->max('delay_minutes'));
    }

    // timetable view of the next departure when no GPS is live
    public static function scheduleEta(ShuttleRoute $route): ?array
    {
        $now = now();
        $cutoff = $now->copy()->startOfMinute();
        $day = $now->format('D');
        $delay = self::activeDelay($route->id);
        $next = $route->departures
            ->filter(fn ($d) => !empty($d->departure_time) && stripos((string) $d->days, $day) !== false)
            ->map(fn ($d) => ['dep' => $d, 'start' => Carbon::parse($now->toDateString() . ' ' . $d->departure_time)->addMinutes($delay)])
            ->filter(fn ($row) => $row['start']->greaterThanOrEqualTo($cutoff))
            ->sortBy(fn ($row) => $row['start']->timestamp)
            ->first();
        if (!$next) {
            return null;
        }
        $start = $next['start'];
        return [
            'departure' => $next['dep']->departure_time,
            'delay' => $delay,
            'stops' => $route->stops->sortBy('seq')->values()
                ->map(fn ($s) => ['stop' => $s->name, 'at' => $start->copy()->addMinutes((int) $s->minutes_from_start)->format('H:i')])
                ->all(),
        ];
    }

    private static function timeToSeconds(string $time): int
    {
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($time), $m)) {
            return ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (isset($m[3]) ? (int) $m[3] : 0);
        }
        $parsed = Carbon::parse('2000-01-01 ' . $time);
        return $parsed->hour * 3600 + $parsed->minute * 60 + $parsed->second;
    }

    // F45: a driver or vehicle cannot have two overlapping shifts, and a driver works at most 10 hours a day
    public static function shiftProblem(array $v, ?int $ignoreId = null): ?string
    {
        $startSec = self::timeToSeconds((string) $v['start_time']);
        $endSec = self::timeToSeconds((string) $v['end_time']);
        if ($startSec >= $endSec) {
            return 'Shift must end after it starts.';
        }
        $same = DriverShift::whereDate('shift_date', $v['shift_date'])->where('status', '!=', 'cancelled')
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))->get();
        $overlap = fn ($s) => self::timeToSeconds((string) $s->start_time) < $endSec && self::timeToSeconds((string) $s->end_time) > $startSec;
        if ($same->where('driver_id', (int) $v['driver_id'])->first($overlap)) {
            return 'This driver already has an overlapping shift that day.';
        }
        if (!empty($v['vehicle_id']) && $same->where('vehicle_id', (int) $v['vehicle_id'])->first($overlap)) {
            return 'This vehicle is already assigned to another shift at that time.';
        }
        $totalSec = $same->where('driver_id', (int) $v['driver_id'])
            ->sum(fn ($s) => max(0, self::timeToSeconds((string) $s->end_time) - self::timeToSeconds((string) $s->start_time)))
            + ($endSec - $startSec);
        if ($totalSec > 36000) {
            return 'Driver would exceed 10 duty hours that day (' . round($totalSec / 3600, 1) . ' h).';
        }
        return null;
    }
}