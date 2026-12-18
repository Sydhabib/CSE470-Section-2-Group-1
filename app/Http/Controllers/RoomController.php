<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $checkDate = $request->input('check_date', now()->toDateString());
        $checkStart = $request->input('check_start', '10:00');
        $checkEnd = $request->input('check_end', '11:30');
        $hasWindow = $request->filled('check_date') || $request->filled('check_start') || $request->filled('check_end');

        $rooms = Room::filter($request->only(['search', 'building', 'room_type', 'min_capacity']))
            ->with(['bookings' => function ($q) use ($checkDate) {
                $q->whereDate('booking_date', $checkDate)
                    ->where('status', 'confirmed')
                    ->orderBy('start_time');
            }])
            ->orderBy('building')
            ->orderBy('room_code')
            ->get();

        foreach ($rooms as $room) {
            $room->slot_available = $room->isAvailableForSlot($checkDate, $checkStart, $checkEnd);
        }

        $buildings = Room::select('building')->distinct()->orderBy('building')->pluck('building');

        return view('facilities.rooms', compact('rooms', 'buildings', 'checkDate', 'checkStart', 'checkEnd', 'hasWindow'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'room_code' => ['required', 'string', 'max:30', 'unique:rooms,room_code'],
            'building' => ['required', 'string', 'max:100'],
            'room_type' => ['required', 'in:classroom,lab,auditorium'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'equipment_summary' => ['nullable', 'string', 'max:255'],
        ]);

        Room::create($v + ['is_active' => true]);

        return redirect()->route('rooms.index')->with('success', "Facility {$v['room_code']} registered.");
    }

    public function toggleStatus(Room $room): RedirectResponse
    {
        if ($room->is_active && $room->bookings()->whereDate('booking_date', '>=', now()->toDateString())->where('status', 'confirmed')->exists()) {
            return back()->withErrors(['error' => "Cannot close {$room->room_code}: active future reservations exist."]);
        }

        $room->update(['is_active' => !$room->is_active]);

        return redirect()->route('rooms.index')->with('success', "Operational status updated for {$room->room_code}.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Room removed from directory.');
    }
}
