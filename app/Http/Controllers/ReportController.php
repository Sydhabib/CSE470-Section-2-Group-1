<?php

namespace App\Http\Controllers;

use App\Models\AssetLoan;
use App\Models\AttendanceRecord;
use App\Models\ClubProposal;
use App\Models\ExamAttempt;
use App\Models\MaintenanceReport;
use App\Models\Rental;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SafetyReport;
use App\Models\TutoringSession;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F54 utilization analytics, F56 semester PDF
class ReportController extends Controller
{
    public const DAY_OPEN = '08:00';
    public const DAY_CLOSE = '17:00';

    // utilization % = booked minutes / open minutes, per room, for the date range
    public static function utilization(Carbon $from, Carbon $to): array
    {
        $openPerDay = (strtotime(self::DAY_CLOSE) - strtotime(self::DAY_OPEN)) / 60;
        $days = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($d->format('D') !== 'Fri') {
                $days++;
            }
        }
        $rows = [];
        foreach (Room::orderBy('building')->orderBy('room_code')->get() as $room) {
            $bookings = RoomBooking::where('room_id', $room->id)->where('status', 'confirmed')
                ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->get();
            $mins = $bookings->sum(fn ($b) => (strtotime($b->end_time) - strtotime($b->start_time)) / 60);
            $seatUse = $bookings->count() ? round($bookings->avg(fn ($b) => $b->attendee_count / max(1, $room->capacity)) * 100, 1) : 0;
            $rows[] = ['room' => $room, 'bookings' => $bookings->count(), 'hours' => round($mins / 60, 1),
                'util' => $days ? round($mins / ($openPerDay * $days) * 100, 1) : 0, 'seat_use' => $seatUse];
        }
        // busiest hours across all rooms
        $hours = array_fill_keys(range(8, 16), 0);
        foreach (RoomBooking::where('status', 'confirmed')->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])->get() as $b) {
            for ($h = (int) substr($b->start_time, 0, 2); $h < (int) ceil((strtotime($b->end_time) - strtotime('00:00')) / 3600) && $h <= 16; $h++) {
                if (isset($hours[$h])) {
                    $hours[$h]++;
                }
            }
        }
        return ['rows' => $rows, 'days' => $days, 'hours' => $hours,
            'overall' => count($rows) ? round(collect($rows)->avg('util'), 1) : 0];
    }

    public function dashboard(Request $request): View
    {
        $from = Carbon::parse($request->input('from', now()->subDays(13)->toDateString()));
        $to = Carbon::parse($request->input('to', now()->addDays(7)->toDateString()));
        $u = self::utilization($from, $to);
        $kpis = [
            'Rentals closed' => Rental::where('status', 'closed')->count(),
            'Tutoring sessions done' => TutoringSession::where('status', 'completed')->count(),
            'Exams graded' => ExamAttempt::where('status', 'graded')->count(),
            'Equipment loans' => AssetLoan::count(),
            'Open maintenance' => MaintenanceReport::where('status', '!=', 'resolved')->count(),
            'Attendance check-ins' => AttendanceRecord::count(),
        ];
        return view('governance.analytics', compact('u', 'from', 'to', 'kpis'));
    }

    public function semester(Request $request)
    {
        $from = Carbon::parse($request->input('from', now()->subMonths(4)->startOfMonth()->toDateString()));
        $to = Carbon::parse($request->input('to', now()->toDateString()));
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $data = [
            'from' => $from, 'to' => $to, 'generated' => now(),
            'users' => User::selectRaw('role, count(*) c')->groupBy('role')->pluck('c', 'role'),
            'util' => self::utilization($from, $to),
            'rentals' => Rental::whereBetween('created_at', $range)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'tutoring' => TutoringSession::whereBetween('created_at', $range)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'exams' => ExamAttempt::with('exam')->where('status', 'graded')->whereBetween('submitted_at', $range)->get()->groupBy('exam.title')
                ->map(fn ($g) => ['n' => $g->count(), 'avg' => round($g->avg(fn ($a) => $a->percentage()), 1)]),
            'maintenance' => MaintenanceReport::whereBetween('created_at', $range)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'safety' => SafetyReport::whereBetween('created_at', $range)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'clubs' => ClubProposal::whereBetween('created_at', $range)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'late_fees' => AssetLoan::whereBetween('returned_at', $range)->sum('late_fee'),
            'ledger' => LedgerService::trialBalance(),
        ];
        AuditLogger::record('report.semester_pdf', null, ['from' => $from->toDateString(), 'to' => $to->toDateString()]);
        if ($request->boolean('html')) {
            return view('reports.semester', $data);
        }
        return Pdf::loadView('reports.semester', $data)->setPaper('a4')->download('CampusSphere_Semester_Report_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.pdf');
    }
    // F56: dedicated Semester PDF Exporter page (date range, HTML preview, and PDF download)
    public function exporter(Request $request): View
    {
        $from = Carbon::parse($request->input('from', now()->subMonths(4)->startOfMonth()->toDateString()));
        $to = Carbon::parse($request->input('to', now()->toDateString()));
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $summary = [
            'users' => User::count(),
            'rooms' => Room::count(),
            'rentals' => Rental::whereBetween('created_at', $range)->count(),
            'tutoring' => TutoringSession::whereBetween('created_at', $range)->count(),
            'exams' => ExamAttempt::where('status', 'graded')->whereBetween('submitted_at', $range)->count(),
            'maintenance' => MaintenanceReport::whereBetween('created_at', $range)->count(),
            'safety' => SafetyReport::whereBetween('created_at', $range)->count(),
            'clubs' => ClubProposal::whereBetween('created_at', $range)->count(),
            'late_fees' => AssetLoan::whereBetween('returned_at', $range)->sum('late_fee'),
        ];

        return view('reports.exporter', compact('from', 'to', 'summary'));
    }
}
