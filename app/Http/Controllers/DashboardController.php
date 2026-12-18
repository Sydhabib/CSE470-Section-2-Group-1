<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();

        $todayConfirmed = RoomBooking::with(['room', 'user'])
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->orderBy('start_time')
            ->get();

        $myUpcoming = RoomBooking::with('room')
            ->where('booked_by', $user->id)
            ->whereDate('booking_date', '>=', $today)
            ->where('status', 'confirmed')
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        $metrics = [
            'active_rooms' => Room::where('is_active', true)->count(),
            'total_rooms' => Room::count(),
            'today_bookings' => $todayConfirmed->count(),
            'my_upcoming' => $myUpcoming->count(),
            'flagged_users' => User::where('is_suspended', true)->count(),
        ];

        return view('dashboard', compact('user', 'metrics', 'todayConfirmed', 'myUpcoming'));
    }
}
