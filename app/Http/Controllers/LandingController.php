<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $stats = [
            'active_rooms' => Room::where('is_active', true)->count(),
            'total_capacity' => Room::where('is_active', true)->sum('capacity'),
            'today_bookings' => RoomBooking::whereDate('booking_date', now()->toDateString())->where('status', 'confirmed')->count(),
            'verified_users' => User::where('is_suspended', false)->count(),
        ];

        $todaySchedule = RoomBooking::with(['room', 'user'])
            ->whereDate('booking_date', now()->toDateString())
            ->where('status', 'confirmed')
            ->orderBy('start_time')
            ->limit(6)
            ->get();

        return view('landing', compact('stats', 'todaySchedule'));
    }
}
