<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\Resource;
use App\Services\AuditLogger;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// F6 catalog, F7 stock tracker, F8 fee calculator, F13 calendar
class ResourceController extends Controller
{
    public function index(Request $request): View
    {
        $q = Resource::with('owner')->where('is_listed', true);
        $rawSearch = $request->input('search');
        if (is_string($rawSearch) && trim($rawSearch) !== '') {
            $s = mb_substr(trim($rawSearch), 0, 100);
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
            $like = "%{$escaped}%";
            $codeRaw = strtoupper(preg_replace('/\s+/', '', $s) ?? '');
            $codeEscaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $codeRaw);
            $codeLike = "%{$codeEscaped}%";
            $q->where(fn ($w) => $w
                ->whereRaw("title like ? escape '!'", [$like])
                ->orWhereRaw("description like ? escape '!'", [$like])
                ->orWhereRaw("course_code like ? escape '!'", [$codeLike]));
        }
        $rawCategory = $request->input('category');
        if (is_string($rawCategory) && trim($rawCategory) !== '') {
            $q->where('category', trim($rawCategory));
        }
        $resources = $q->latest()->orderByDesc('id')->get();
        foreach ($resources as $r) {
            $r->free_now = RentalService::stockNow($r);
        }
        $categories = (array) config('campussphere.resource_categories', []);
        $counts = Resource::where('is_listed', true)->selectRaw('category, count(*) c')->groupBy('category')->pluck('c', 'category');
        return view('resources.index', compact('resources', 'categories', 'counts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in((array) config('campussphere.resource_categories', []))],
            'course_code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'condition' => ['required', Rule::in(array_keys((array) config('campussphere.conditions', [])))],
            'item_value' => ['required', 'integer', 'min:0', 'max:200000'],
            'daily_fee' => ['required', 'integer', 'min:0', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);
        if ((int) $v['item_value'] === 0 && (int) $v['daily_fee'] === 0) {
            return back()->withInput()->withErrors(['daily_fee' => 'Set either a daily fee or an item value above 0 so escrow can be held.']);
        }
        if (!empty($v['course_code'])) {
            $cleaned = strtoupper(preg_replace('/\s+/', '', $v['course_code']) ?? '');
            $v['course_code'] = $cleaned !== '' ? $cleaned : null;
        }
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('resources', 'public');
            if (!$photoPath) {
                return back()->withInput()->withErrors(['photo' => 'Failed to store the item photo. Please try again.']);
            }
            $v['photo_path'] = $photoPath;
        }
        unset($v['photo']);

        try {
            $r = Resource::create($v + ['owner_id' => $request->user()->id]);
            AuditLogger::record('resource.listed', $r);
        } catch (\Throwable $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            throw $e;
        }
        return redirect()->route('resources.show', $r)->with('success', 'Item listed in the catalog.');
    }

    public function show(Request $request, Resource $resource): View
    {
        $rawMonth = $request->input('month');
        $month = (is_string($rawMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth))
            ? Carbon::createFromFormat('!Y-m-d', $rawMonth . '-01')->startOfDay()
            : now()->startOfMonth();

        $calendar = RentalService::calendar($resource, $month);
        $start = self::parseDateInput($request->input('start')) ?? now()->addDay()->toDateString();
        $end = self::parseDateInput($request->input('end')) ?? now()->addDays(3)->toDateString();
        $quote = null;
        $free = null;
        if ($start <= $end) {
            $quote = RentalService::quote($resource, $request->user(), $start, $end);
            $free = RentalService::freeUnits($resource, $start, $end);
        }
        $rentals = $resource->rentals()->with('borrower')->latest()->limit(10)->get();
        return view('resources.show', compact('resource', 'calendar', 'month', 'quote', 'free', 'start', 'end', 'rentals'));
    }

    public function toggle(Request $request, Resource $resource): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $resource->owner_id === (int) $user->id || $user->isAdmin(), 403);
        $resource->update(['is_listed' => !$resource->is_listed]);
        return back()->with('success', $resource->is_listed ? 'Item is listed again.' : 'Item hidden from the catalog.');
    }

    public function stock(): View
    {
        $resources = Resource::with('owner')->orderBy('category')->orderBy('title')->get();
        $today = now()->toDateString();
        foreach ($resources as $r) {
            $r->free_now = RentalService::stockNow($r);
            $r->out_now = Rental::where('resource_id', $r->id)->where('status', 'active')->count();
            $r->reserved = Rental::where('resource_id', $r->id)->where('status', 'approved')->whereDate('start_date', '>', $today)->count();
            $r->waiting = Rental::where('resource_id', $r->id)->where('status', 'requested')->count();
        }
        return view('resources.stock', compact('resources'));
    }
    public function calculator(Request $request): View
    {
        $user = $request->user();
        $resources = Resource::with('owner')
            ->where('is_listed', true)
            ->orderBy('title')
            ->get();

        $conditions = (array) config('campussphere.conditions', []);
        $mode = $request->input('mode') === 'custom' ? 'custom' : 'catalog';

        $selected = null;
        $rawId = $request->input('resource_id');
        if (is_scalar($rawId) && ctype_digit((string) $rawId)) {
            $selected = $resources->firstWhere('id', (int) $rawId);
        }
        if (!$selected && $resources->isNotEmpty()) {
            $selected = $resources->first();
        }

        $start = self::parseDateInput($request->input('start')) ?? now()->addDay()->toDateString();
        $end = self::parseDateInput($request->input('end')) ?? now()->addDays(3)->toDateString();

        $defaultCondition = (string) (array_key_first($conditions) ?? 'good');
        $customValue = $request->filled('item_value') && is_numeric($request->input('item_value'))
            ? max(0, min(200000, (int) $request->input('item_value')))
            : ($selected ? (int) $selected->item_value : 1000);
        $customFee = $request->filled('daily_fee') && is_numeric($request->input('daily_fee'))
            ? max(0, min(5000, (int) $request->input('daily_fee')))
            : ($selected ? (int) $selected->daily_fee : 25);
        $rawCondition = $request->input('condition');
        $customCondition = (is_string($rawCondition) && array_key_exists($rawCondition, $conditions))
            ? $rawCondition
            : ($selected ? (string) $selected->condition : $defaultCondition);

        $dateError = null;
        $quote = null;
        $free = null;

        if ($start > $end) {
            $dateError = 'End date must be on or after the start date.';
        } elseif ($mode === 'custom') {
            $preview = new Resource([
                'item_value' => $customValue,
                'daily_fee' => $customFee,
                'condition' => $customCondition,
            ]);
            $quote = RentalService::quote($preview, $user, $start, $end);
        } elseif ($selected) {
            $quote = RentalService::quote($selected, $user, $start, $end);
            $free = RentalService::freeUnits($selected, $start, $end);
        }

        return view('resources.calculator', compact(
            'resources',
            'selected',
            'conditions',
            'mode',
            'start',
            'end',
            'customValue',
            'customFee',
            'customCondition',
            'quote',
            'free',
            'dateError',
        ));
    }
    public function calendar(Request $request): View
    {
        $resources = Resource::with('owner')
            ->where('is_listed', true)
            ->orderBy('title')
            ->get();

        $selected = null;
        $rawId = $request->input('resource_id');
        if (is_scalar($rawId) && ctype_digit((string) $rawId)) {
            $selected = $resources->firstWhere('id', (int) $rawId);
        }
        if (!$selected && $resources->isNotEmpty()) {
            $selected = $resources->first();
        }

        $rawMonth = $request->input('month');
        $month = (is_string($rawMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth))
            ? Carbon::createFromFormat('!Y-m-d', $rawMonth . '-01')->startOfDay()
            : now()->startOfMonth();

        $start = self::parseDateInput($request->input('start')) ?? now()->addDay()->toDateString();
        $end = self::parseDateInput($request->input('end')) ?? now()->addDays(3)->toDateString();

        $calendar = [];
        $quote = null;
        $free = null;
        $dateError = null;

        if ($start > $end) {
            $dateError = 'End date must be on or after the start date.';
        }

        if ($selected) {
            $calendar = RentalService::calendar($selected, $month);
            if ($dateError === null) {
                $quote = RentalService::quote($selected, $request->user(), $start, $end);
                $free = RentalService::freeUnits($selected, $start, $end);
            }
        }

        return view('resources.calendar', compact(
            'resources',
            'selected',
            'month',
            'calendar',
            'start',
            'end',
            'quote',
            'free',
            'dateError',
        ));
    }
    private static function parseDateInput(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return null;
        }
        $parsed = Carbon::createFromFormat('!Y-m-d', $trimmed);
        return ($parsed && $parsed->format('Y-m-d') === $trimmed) ? $trimmed : null;
    }
}