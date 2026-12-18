<?php

namespace App\Http\Controllers;

use App\Models\DriverShift;
use App\Models\Notice;
use App\Models\OccupancyLog;
use App\Models\ShuttleRoute;
use App\Models\TransitAlert;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AuditLogger;
use App\Services\TransitService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// F41-F46
class TransitController extends Controller
{
    private static function timeToSeconds(string $time): int
    {
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($time), $m)) {
            return ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (isset($m[3]) ? (int) $m[3] : 0);
        }
        $parsed = Carbon::parse('2000-01-01 ' . $time);
        return $parsed->hour * 3600 + $parsed->minute * 60 + $parsed->second;
    }

    // F41
    public function index(): View
    {
        $routes = ShuttleRoute::with(['stops', 'departures', 'vehicles'])->orderBy('code')->get();
        foreach ($routes as $r) {
            $r->next = TransitService::scheduleEta($r);
        }
        $alerts = TransitAlert::with('route')->where('is_active', true)->latest()->get();
        return view('transit.index', compact('routes', 'alerts'));
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:shuttle_routes,code'],
            'name' => ['required', 'string', 'max:120'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'avg_speed_kmh' => ['required', 'integer', 'between:5,80'],
            'stops' => ['required', 'string'],
            'departures' => ['required', 'string'],
        ]);

        // stops: one per line "Name, lat, lng, minutes"
        $parsedStops = [];
        $seq = 1;
        foreach (preg_split('/\r?\n/', trim($v['stops'])) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $p = array_map('trim', explode(',', $line));
            if (count($p) !== 4 || $p[0] === '' || !is_numeric($p[1]) || !is_numeric($p[2]) || !is_numeric($p[3])) {
                return back()->withInput()->withErrors(['stops' => "Invalid stop line: '{$line}'. Use: Name, lat, lng, minutes"]);
            }
            $lat = (float) $p[1];
            $lng = (float) $p[2];
            $mins = (int) $p[3];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $mins < 0) {
                return back()->withInput()->withErrors(['stops' => "Out-of-range coordinates or minutes on stop line: '{$line}'."]);
            }
            $parsedStops[] = [
                'seq' => $seq++,
                'name' => mb_substr($p[0], 0, 120),
                'lat' => $lat,
                'lng' => $lng,
                'minutes_from_start' => $mins,
            ];
        }
        if (!$parsedStops) {
            return back()->withInput()->withErrors(['stops' => 'Add at least one valid stop.']);
        }

        $parsedDepartures = [];
        foreach (array_filter(array_map('trim', explode(',', $v['departures'])), fn ($t) => $t !== '') as $t) {
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $t)) {
                return back()->withInput()->withErrors(['departures' => "Invalid departure time '{$t}'. Use 24-hour HH:MM."]);
            }
            $parsedDepartures[] = $t;
        }
        if (!$parsedDepartures) {
            return back()->withInput()->withErrors(['departures' => 'Add at least one valid departure time (HH:MM).']);
        }

        $route = DB::transaction(function () use ($v, $parsedStops, $parsedDepartures) {
            $route = ShuttleRoute::create(collect($v)->only(['code', 'name', 'color', 'avg_speed_kmh'])->all());
            foreach ($parsedStops as $stop) {
                $route->stops()->create($stop);
            }
            foreach ($parsedDepartures as $t) {
                $route->departures()->create(['departure_time' => $t]);
            }
            return $route;
        });

        AuditLogger::record('transit.route_created', $route);
        return back()->with('success', "Route {$route->code} created with " . count($parsedStops) . ' stops.');
    }

    // F42
    public function map(): View
    {
        $routes = ShuttleRoute::with('stops')->where('is_active', true)->get();
        $routesJson = $routes->map(fn ($r) => [
            'code' => $r->code,
            'color' => $r->color,
            'stops' => $r->stops->sortBy('seq')->values()->map(fn ($s) => [$s->lat, $s->lng, $s->name])->all(),
        ])->all();
        return view('transit.map', compact('routes', 'routesJson'));
    }

    // live feed for the map, occupancy board and ETA panels
    public function feed(): JsonResponse
    {
        $vehicles = Vehicle::with('route.stops')->where('status', 'in_service')->get()->map(fn ($v) => [
            'id' => $v->id, 'plate' => $v->plate, 'route' => $v->route?->code, 'color' => $v->route?->color ?? '#64748b',
            'lat' => $v->lat, 'lng' => $v->lng, 'speed' => $v->speed_kmh, 'occupancy' => $v->occupancy, 'capacity' => $v->capacity,
            'load' => $v->loadPercent(), 'stale' => !$v->last_ping_at || $v->last_ping_at->lt(now()->subMinutes(2)),
            'last_ping' => $v->last_ping_at?->diffForHumans(), 'etas' => TransitService::etas($v),
        ]);
        $alerts = TransitAlert::with('route')->where('is_active', true)->latest()->get()->map(fn ($a) => [
            'type' => $a->type, 'message' => $a->message, 'route' => $a->route?->code, 'delay' => $a->delay_minutes,
        ]);
        return response()->json(['vehicles' => $vehicles, 'alerts' => $alerts, 'time' => now()->format('H:i:s')]);
    }

    // driver console: GPS pings (browser geolocation) and boarding counts
    public function driver(Request $request): View
    {
        $nowSec = self::timeToSeconds(now()->format('H:i:s'));
        $shift = DriverShift::with(['vehicle.route.stops'])
            ->where('driver_id', $request->user()->id)
            ->whereDate('shift_date', now()->toDateString())
            ->where('status', '!=', 'cancelled')
            ->orderBy('start_time')
            ->get()
            ->first(fn ($s) => self::timeToSeconds((string) $s->end_time) >= $nowSec);
        $vehicles = Vehicle::with('route.stops')->orderBy('plate')->get();
        $stopsJson = $vehicles->mapWithKeys(fn ($v) => [
            $v->id => $v->route ? $v->route->stops->sortBy('seq')->values()->map(fn ($s) => [$s->lat, $s->lng])->all() : [],
        ])->all();
        return view('transit.driver', compact('shift', 'vehicles', 'stopsJson'));
    }

    public function ping(Request $request, Vehicle $vehicle): JsonResponse
    {
        $v = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0', 'max:150'],
        ]);
        $lat = (float) $v['lat'];
        $lng = (float) $v['lng'];
        $speed = isset($v['speed_kmh']) ? (float) $v['speed_kmh'] : null;
        // no speed from the device: work it out from the last ping
        if ($speed === null && $vehicle->lat !== null && $vehicle->lng !== null && $vehicle->last_ping_at) {
            $secs = max(1, (int) $vehicle->last_ping_at->diffInSeconds(now()));
            $speed = round(TransitService::haversineKm((float) $vehicle->lat, (float) $vehicle->lng, $lat, $lng) / ($secs / 3600), 1);
            $speed = min($speed, 120);
        }
        $vehicle->update(['lat' => $lat, 'lng' => $lng, 'speed_kmh' => $speed, 'last_ping_at' => now(), 'status' => 'in_service']);
        $fresh = $vehicle->fresh('route.stops');
        return response()->json(['ok' => true, 'speed' => $speed, 'etas' => $fresh ? TransitService::etas($fresh) : []]);
    }

    // F43
    public function occupancy(): View
    {
        $vehicles = Vehicle::with('route')->orderBy('plate')->get();
        $logs = OccupancyLog::latest()->limit(25)->get();
        return view('transit.occupancy', compact('vehicles', 'logs'));
    }

    public function board(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $v = $request->validate([
            'boarded' => ['required', 'integer', 'min:0', 'max:100'],
            'alighted' => ['required', 'integer', 'min:0', 'max:100'],
            'stop_name' => ['nullable', 'string', 'max:100'],
        ]);
        $error = null;
        $result = DB::transaction(function () use ($vehicle, $v, &$error) {
            $locked = Vehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            $boarded = (int) $v['boarded'];
            $alighted = (int) $v['alighted'];
            if ($alighted > $locked->occupancy) {
                $error = ['alighted' => "Only {$locked->occupancy} passengers are on board."];
                return null;
            }
            $after = $locked->occupancy - $alighted + $boarded;
            if ($after > $locked->capacity) {
                $maxBoard = max(0, $locked->capacity - $locked->occupancy + $alighted);
                $error = ['boarded' => "Over capacity: {$after}/{$locked->capacity}. Only {$maxBoard} can board."];
                return null;
            }
            $locked->update(['occupancy' => $after]);
            OccupancyLog::create([
                'vehicle_id' => $locked->id,
                'stop_name' => $v['stop_name'] ?? null,
                'boarded' => $boarded,
                'alighted' => $alighted,
                'occupancy_after' => $after,
            ]);
            return ['plate' => $locked->plate, 'after' => $after, 'capacity' => $locked->capacity, 'load' => $locked->loadPercent()];
        });
        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', "{$result['plate']}: {$result['after']}/{$result['capacity']} on board" . ($result['load'] >= 90 ? ' (almost full).' : '.'));
    }

    // F44
    public function eta(Request $request): View
    {
        $routes = ShuttleRoute::with(['stops', 'departures', 'vehicles'])->where('is_active', true)->orderBy('code')->get();
        $routeId = is_scalar($request->input('route')) ? (int) $request->input('route') : 0;
        $route = $routes->firstWhere('id', $routeId) ?? $routes->first();
        if ($route) {
            $route->vehicles->each(fn ($v) => $v->setRelation('route', $route));
        }
        $live = $route
            ? $route->vehicles->where('status', 'in_service')->filter(fn ($v) => $v->lat !== null && $v->lng !== null)->map(fn ($v) => ['vehicle' => $v, 'etas' => TransitService::etas($v)])
            : collect();
        $schedule = $route ? TransitService::scheduleEta($route) : null;
        return view('transit.eta', compact('routes', 'route', 'live', 'schedule'));
    }

    // F45
    public function shifts(Request $request): View
    {
        $rawDate = $request->input('date');
        $date = (is_string($rawDate) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawDate, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]))
            ? $rawDate
            : now()->toDateString();
        $shifts = DriverShift::with(['driver', 'vehicle', 'route'])->whereDate('shift_date', $date)->orderBy('start_time')->get();
        $drivers = User::where('role', 'driver')->orderBy('name')->get();
        $vehicles = Vehicle::orderBy('plate')->get();
        $routes = ShuttleRoute::orderBy('code')->get();
        $hours = $shifts->where('status', '!=', 'cancelled')
            ->groupBy('driver_id')
            ->map(fn ($g) => round($g->sum(fn ($s) => max(0, self::timeToSeconds((string) $s->end_time) - self::timeToSeconds((string) $s->start_time))) / 3600, 1));
        return view('transit.shifts', compact('date', 'shifts', 'drivers', 'vehicles', 'routes', 'hours'));
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'driver_id' => ['required', 'exists:users,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'shuttle_route_id' => ['nullable', 'exists:shuttle_routes,id'],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);
        $v['shift_date'] = Carbon::parse($v['shift_date'])->toDateString();

        $error = null;
        $shift = DB::transaction(function () use ($v, &$error) {
            $driver = User::whereKey($v['driver_id'])->lockForUpdate()->first();
            if (!$driver || $driver->role !== 'driver') {
                $error = ['driver_id' => 'Only driver accounts can take shifts.'];
                return null;
            }
            $vehicle = Vehicle::whereKey($v['vehicle_id'])->lockForUpdate()->first();
            if (!$vehicle) {
                $error = ['vehicle_id' => 'Selected vehicle no longer exists.'];
                return null;
            }
            if ($p = TransitService::shiftProblem($v)) {
                $error = ['start_time' => $p];
                return null;
            }
            $s = DriverShift::create($v);
            if (!empty($v['shuttle_route_id'])) {
                $vehicle->update(['shuttle_route_id' => $v['shuttle_route_id']]);
            }
            return $s;
        });

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        AuditLogger::record('transit.shift_assigned', $shift);
        return back()->with('success', 'Shift assigned.');
    }

    public function cancelShift(DriverShift $shift): RedirectResponse
    {
        if ($shift->status !== 'cancelled') {
            $shift->update(['status' => 'cancelled']);
        }
        return back()->with('success', 'Shift cancelled.');
    }

    // F46
    public function alerts(): View
    {
        $alerts = TransitAlert::with(['route', 'vehicle'])->latest()->limit(40)->get();
        $routes = ShuttleRoute::orderBy('code')->get();
        $vehicles = Vehicle::orderBy('plate')->get();
        return view('transit.alerts', compact('alerts', 'routes', 'vehicles'));
    }

    public function storeAlert(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'type' => ['required', 'in:delay,emergency,info'],
            'shuttle_route_id' => ['nullable', 'exists:shuttle_routes,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'message' => ['required', 'string', 'max:255'],
            'delay_minutes' => ['nullable', 'integer', 'min:0', 'max:240'],
        ]);
        $v['delay_minutes'] = $v['type'] === 'delay' ? (int) ($v['delay_minutes'] ?? 0) : 0;

        $a = DB::transaction(function () use ($v, $request) {
            $alert = TransitAlert::create(array_merge($v, ['created_by' => $request->user()->id]));
            // emergencies also go out as an urgent notice to everyone (F51)
            if ($alert->type === 'emergency') {
                $routeCode = $alert->route?->code;
                Notice::create([
                    'author_id' => $request->user()->id,
                    'title' => 'Transit emergency' . ($routeCode ? " on {$routeCode}" : ''),
                    'body' => $alert->message,
                    'priority' => 'urgent',
                    'expires_at' => now()->addHours(6),
                ]);
            }
            return $alert;
        });

        AuditLogger::record('transit.alert_' . $a->type, $a);
        return back()->with('success', ucfirst($a->type) . ' alert published' . ($a->delay_minutes ? ", ETAs now include +{$a->delay_minutes} min" : '') . '.');
    }

    public function resolveAlert(TransitAlert $alert): RedirectResponse
    {
        if ($alert->is_active) {
            $alert->update(['is_active' => false, 'resolved_at' => now()]);
        }
        return back()->with('success', 'Alert resolved.');
    }
}