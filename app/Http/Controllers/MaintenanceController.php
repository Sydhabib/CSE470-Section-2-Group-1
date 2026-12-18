<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceReport;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F40: anyone reports damage; a critical report on a room takes the room offline until resolved
class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $reports = MaintenanceReport::with(['reporter', 'room', 'asset', 'assignee'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")->latest()->get();
        $rooms = Room::orderBy('room_code')->get();
        $assets = Asset::orderBy('asset_tag')->get();
        $staff = User::whereIn('role', ['admin', 'faculty'])->orderBy('name')->get();
        return view('facilities.maintenance', compact('reports', 'rooms', 'assets', 'staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate(['room_id' => ['nullable', 'exists:rooms,id'], 'asset_id' => ['nullable', 'exists:assets,id'], 'location_text' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'in:electrical,plumbing,furniture,av_equipment,network,cleaning,other'], 'severity' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'min:10', 'max:1000'], 'photo' => ['nullable', 'image', 'max:4096']]);
        if (empty($v['room_id']) && empty($v['asset_id']) && empty($v['location_text'])) {
            return back()->withInput()->withErrors(['location_text' => 'Pick a room, an asset or write the location.']);
        }
        if ($request->hasFile('photo')) {
            $v['photo_path'] = $request->file('photo')->store('maintenance', 'public');
        }
        unset($v['photo']);
        $r = MaintenanceReport::create($v + ['reporter_id' => $request->user()->id]);
        $msg = 'Report submitted (#' . $r->id . ').';
        if ($r->severity === 'critical' && $r->room) {
            $r->room->update(['is_active' => false]);
            $msg .= " {$r->room->room_code} was taken offline until it is fixed.";
        }
        if ($r->asset && in_array($r->severity, ['high', 'critical'], true) && $r->asset->status === 'available') {
            $r->asset->update(['status' => 'maintenance']);
        }
        AuditLogger::record('maintenance.reported', $r);
        return back()->with('success', $msg);
    }

    public function update(Request $request, MaintenanceReport $report): RedirectResponse
    {
        $v = $request->validate(['status' => ['required', 'in:assigned,in_progress,resolved'], 'assigned_to' => ['nullable', 'exists:users,id'], 'resolution_note' => ['nullable', 'string', 'max:255']]);
        if ($v['status'] === 'resolved') {
            $v['resolved_at'] = now();
            if ($report->room && $report->severity === 'critical') {
                $report->room->update(['is_active' => true]);
            }
            if ($report->asset && $report->asset->status === 'maintenance') {
                $report->asset->update(['status' => 'available']);
            }
        }
        $report->update(array_filter($v, fn ($x) => $x !== null));
        AuditLogger::record('maintenance.' . $v['status'], $report);
        return back()->with('success', "Report #{$report->id} is now {$v['status']}.");
    }
}
