<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomBookingController extends Controller
{
    public function index(Request $request): View
    {
        $rooms = Room::where('is_active', true)->orderBy('building')->orderBy('room_code')->get();
        $query = RoomBooking::with(['room', 'user'])->orderByDesc('booking_date')->orderBy('start_time');

        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->input('date'));
        }
        if ($request->filled('room_id')) {
            $query->where('room_id', (int) $request->input('room_id'));
        }

        $bookings = $query->limit(40)->get();
        $selectedRoomId = $request->input('room_id');

        return view('facilities.bookings', compact('rooms', 'bookings', 'selectedRoomId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'course_or_event' => ['required', 'string', 'min:3', 'max:150'],
            'attendee_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $room = Room::findOrFail($v['room_id']);

        if (!$room->is_active) {
            return back()->withInput()->withErrors(['room_id' => "{$room->room_code} is currently offline for maintenance."]);
        }

        if ($v['attendee_count'] > $room->capacity) {
            return back()->withInput()->withErrors(['attendee_count' => "Headcount ({$v['attendee_count']}) exceeds {$room->room_code} capacity ({$room->capacity})."]);
        }

        $conflict = RoomBooking::findConflict($room->id, $v['booking_date'], $v['start_time'], $v['end_time']);
        if ($conflict) {
            $holder = $conflict->user ? $conflict->user->name : 'Another user';
            return back()->withInput()->withErrors(['start_time' => "Conflict detected on {$room->room_code}: {$conflict->course_or_event} ({$conflict->start_time}-{$conflict->end_time}) reserved by {$holder}."]);
        }

        RoomBooking::create($v + ['booked_by' => $request->user()->id, 'status' => 'confirmed']);

        return redirect()->route('bookings.index')->with('success', "Reservation confirmed for {$room->room_code} on {$v['booking_date']}.");
    }

    public function cancel(Request $request, RoomBooking $booking): RedirectResponse
    {
        $user = $request->user();
        if (!$user->isAdmin() && $booking->booked_by !== $user->id) {
            abort(403, 'Only the reservation owner or an administrator can cancel this slot.');
        }

        $booking->update(['status' => 'cancelled']);

        return redirect()->route('bookings.index')->with('success', 'Reservation cancelled and slot released.');
    }
}
