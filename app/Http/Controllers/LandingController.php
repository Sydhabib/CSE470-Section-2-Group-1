<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');

        $rooms = Room::with(['bookings' => function ($query) use ($today) {
            $query->select(['id', 'room_id', 'booking_date', 'start_time', 'end_time', 'status'])
                ->whereDate('booking_date', $today)
                ->where('status', 'confirmed')
                ->orderBy('start_time');
        }])
            ->orderByDesc('is_active')
            ->orderBy('building')
            ->orderBy('room_code')
            ->get();

        $roomCards = $rooms->map(function (Room $room) use ($nowTime) {
            $bookingsToday = $room->bookings;
            $activeNow = null;
            $nextBooking = null;

            if ($room->is_active) {
                $activeNow = $bookingsToday->first(function (RoomBooking $slot) use ($nowTime) {
                    $start = substr((string) $slot->start_time, 0, 5) . ':00';
                    $end = substr((string) $slot->end_time, 0, 5) . ':00';
                    return $start <= $nowTime && $end > $nowTime;
                });

                $nextBooking = $bookingsToday->first(function (RoomBooking $slot) use ($nowTime) {
                    $start = substr((string) $slot->start_time, 0, 5) . ':00';
                    return $start > $nowTime;
                });
            }

            if (!$room->is_active) {
                $statusLabel = 'Maintenance';
                $statusTone = 'bad';
                $statusNote = 'Temporarily closed for booking';
            } elseif ($activeNow) {
                $statusLabel = 'In Use Now';
                $statusTone = 'warn';
                $statusNote = 'Free after ' . $this->formatClock((string) $activeNow->end_time);
            } elseif ($nextBooking) {
                $statusLabel = 'Available Now';
                $statusTone = 'ok';
                $statusNote = 'Next booking at ' . $this->formatClock((string) $nextBooking->start_time);
            } else {
                $statusLabel = 'Open All Day';
                $statusTone = 'ok';
                $statusNote = 'No bookings scheduled today';
            }

            return [
                'room' => $room,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
                'status_note' => $statusNote,
                'today_count' => $bookingsToday->count(),
                'image_url' => $this->resolveRoomImage((string) $room->room_type),
            ];
        });

        $todaySchedule = RoomBooking::with(['room:id,room_code,building,room_type'])
            ->select(['id', 'room_id', 'booking_date', 'start_time', 'end_time', 'status'])
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->orderBy('start_time')
            ->limit(12)
            ->get()
            ->map(function (RoomBooking $slot) use ($nowTime) {
                $start = substr((string) $slot->start_time, 0, 5) . ':00';
                $end = substr((string) $slot->end_time, 0, 5) . ':00';

                if ($end <= $nowTime) {
                    $state = 'Completed';
                    $tone = 'muted';
                } elseif ($start <= $nowTime && $end > $nowTime) {
                    $state = 'In Session';
                    $tone = 'warn';
                } else {
                    $state = 'Booked';
                    $tone = 'info';
                }

                return [
                    'room_code' => $slot->room->room_code ?? 'Room',
                    'building' => $slot->room->building ?? '',
                    'room_type' => $slot->room->room_type ?? '',
                    'window' => $this->formatClock((string) $slot->start_time) . ' – ' . $this->formatClock((string) $slot->end_time),
                    'state' => $state,
                    'tone' => $tone,
                ];
            });

        $heroImageUrl = $this->resolveHeroImage();

        $checkInput = [
            'room_id' => $request->query('room_id', ''),
            'date' => $request->query('date', $today),
            'start_time' => $request->query('start_time', '10:00'),
            'end_time' => $request->query('end_time', '11:30'),
        ];

        $checkResult = null;
        if ($request->filled('check_slot')) {
            $validator = Validator::make($checkInput, [
                'room_id' => ['required', 'integer', 'exists:rooms,id'],
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ], [
                'end_time.after' => 'End time must be later than the start time.',
            ]);

            if ($validator->fails()) {
                $checkResult = [
                    'state' => 'error',
                    'title' => 'Please check your selection',
                    'message' => $validator->errors()->first(),
                ];
            } else {
                $data = $validator->validated();
                $selectedRoom = Room::find((int) $data['room_id']);
                $prettyDate = Carbon::createFromFormat('Y-m-d', $data['date'])->format('M d, Y');
                $prettyWindow = $this->formatClock($data['start_time']) . ' – ' . $this->formatClock($data['end_time']);

                if (!$selectedRoom || !$selectedRoom->is_active) {
                    $checkResult = [
                        'state' => 'maintenance',
                        'title' => ($selectedRoom->room_code ?? 'This room') . ' is unavailable',
                        'message' => 'This space is currently marked under maintenance and cannot be reserved.',
                    ];
                } else {
                    $startFull = $data['start_time'] . ':00';
                    $endFull = $data['end_time'] . ':00';

                    $conflicts = $selectedRoom->bookings()
                        ->select(['id', 'start_time', 'end_time'])
                        ->whereDate('booking_date', $data['date'])
                        ->where('status', 'confirmed')
                        ->where('start_time', '<', $endFull)
                        ->where('end_time', '>', $startFull)
                        ->orderBy('start_time')
                        ->get();

                    if ($conflicts->isEmpty()) {
                        $checkResult = [
                            'state' => 'available',
                            'title' => $selectedRoom->room_code . ' is free on ' . $prettyDate,
                            'message' => 'No booking conflicts found for ' . $prettyWindow . ' (' . $selectedRoom->capacity . ' seats).',
                        ];
                    } else {
                        $windows = $conflicts->map(function (RoomBooking $slot) {
                            return $this->formatClock((string) $slot->start_time) . ' – ' . $this->formatClock((string) $slot->end_time);
                        })->implode(', ');

                        $checkResult = [
                            'state' => 'conflict',
                            'title' => $selectedRoom->room_code . ' is already booked',
                            'message' => 'Your request (' . $prettyWindow . ') overlaps with existing booking(s) on ' . $prettyDate . ': ' . $windows . '.',
                        ];
                    }
                }
            }
        }

        return view('landing', compact(
            'rooms',
            'roomCards',
            'todaySchedule',
            'heroImageUrl',
            'checkInput',
            'checkResult'
        ));
    }

    private function formatClock(string $time): string
    {
        $hhmm = substr($time, 0, 5);
        return Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');
    }

    private function resolveHeroImage(): ?string
    {
        foreach (['hero-campus.webp', 'hero-campus.jpg', 'hero-campus.png'] as $file) {
            if (file_exists(public_path('images/' . $file))) {
                return asset('images/' . $file);
            }
        }
        return null;
    }

    private function resolveRoomImage(string $roomType): ?string
    {
        $type = strtolower($roomType);
        $candidates = [];

        if (str_contains($type, 'lab') || str_contains($type, 'computer')) {
            $candidates = ['room-lab.webp', 'room-lab.jpg', 'room-lab.png'];
        } elseif (str_contains($type, 'audit') || str_contains($type, 'seminar') || str_contains($type, 'hall')) {
            $candidates = ['room-auditorium.webp', 'room-auditorium.jpg', 'room-auditorium.png'];
        } elseif (str_contains($type, 'study') || str_contains($type, 'group') || str_contains($type, 'meeting')) {
            $candidates = ['room-study.webp', 'room-study.jpg', 'room-study.png'];
        } else {
            $candidates = ['room-lecture.webp', 'room-lecture.jpg', 'room-lecture.png'];
        }

        foreach ($candidates as $file) {
            if (file_exists(public_path('images/' . $file))) {
                return asset('images/' . $file);
            }
        }

        return null;
    }
}