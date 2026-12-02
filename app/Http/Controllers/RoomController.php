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
        $query = Room::with(['bookings' => function ($q) {
            $q->whereDate('booking_date', now()->toDateString())
              ->where('status', 'confirmed')
              ->orderBy('start_time');
        }]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('room_code', 'like', "%{$search}%")
                  ->orWhere('building', 'like', "%{$search}%");
            });
        }

        if ($request->filled('building')) {
            $query->where('building', $request->input('building'));
        }

        if ($request->filled('room_type')) {
            $query->where('room_type', $request->input('room_type'));
        }

        if ($request->filled('min_capacity')) {
            $query->where('capacity', '>=', (int) $request->input('min_capacity'));
        }

        $rooms = $query->orderBy('building')->orderBy('room_code')->get();
        $buildings = Room::select('building')->distinct()->orderBy('building')->pluck('building');

        return view('facilities.rooms', compact('rooms', 'buildings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_code' => ['required', 'string', 'max:30', 'unique:rooms,room_code'],
            'building' => ['required', 'string', 'max:100'],
            'room_type' => ['required', 'in:classroom,lab,auditorium'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        Room::create($validated + ['is_active' => true]);

        return redirect()->route('rooms.index')->with('success', 'Room added to campus directory.');
    }

    public function toggleStatus(Room $room): RedirectResponse
    {
        $room->update(['is_active' => !$room->is_active]);

        return redirect()->route('rooms.index')->with('success', "Status updated for {$room->room_code}.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Room removed from directory.');
    }
}
