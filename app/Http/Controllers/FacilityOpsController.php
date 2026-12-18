<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Room;
use App\Models\SeatPlan;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SeatPlanGenerator;
use App\Services\TimetableGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F34 timetable generator, F35 seat plan generator
class FacilityOpsController extends Controller
{
    public function timetable(Request $request): View
    {
        $sections = CourseSection::orderBy('course_code')->orderBy('section')->get();
        $classes = TimetableEntry::with(['section', 'room'])->where('kind', 'class')->get();
        $exams = TimetableEntry::with(['section', 'room'])->where('kind', 'exam')->orderBy('exam_date')->orderBy('start_time')->get();
        $faculty = User::where('role', 'faculty')->orderBy('name')->get();
        return view('facilities.timetable', [
            'sections' => $sections, 'classes' => $classes, 'exams' => $exams, 'faculty' => $faculty,
            'days' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Sat'], 'slots' => TimetableGenerator::SLOTS,
        ]);
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'course_code' => ['required', 'string', 'max:20'], 'section' => ['required', 'string', 'max:5'], 'title' => ['required', 'string', 'max:120'],
            'faculty_name' => ['required', 'string', 'max:100'], 'enrolled' => ['required', 'integer', 'min:1', 'max:500'],
            'sessions_per_week' => ['required', 'integer', 'between:1,2'],
        ]);
        $v['course_code'] = strtoupper(preg_replace('/\s+/', '', $v['course_code']));
        if (CourseSection::where('course_code', $v['course_code'])->where('section', $v['section'])->exists()) {
            return back()->withErrors(['section' => 'This course section already exists.']);
        }
        CourseSection::create($v + ['needs_lab' => $request->boolean('needs_lab'), 'faculty_id' => User::where('name', $v['faculty_name'])->value('id')]);
        return back()->with('success', 'Course section added.');
    }

    public function destroySection(CourseSection $section): RedirectResponse
    {
        $section->delete();
        return back()->with('success', 'Section removed.');
    }

    public function generate(Request $request): RedirectResponse
    {
        $v = $request->validate(['kind' => ['required', 'in:class,exam'], 'start_date' => ['required_if:kind,exam', 'nullable', 'date'], 'days' => ['nullable', 'integer', 'between:1,20']]);
        $r = $v['kind'] === 'class' ? TimetableGenerator::generateClasses() : TimetableGenerator::generateExams($v['start_date'], (int) ($v['days'] ?? 6));
        AuditLogger::record('timetable.generated', null, ['kind' => $v['kind']] + $r);
        $msg = ucfirst($v['kind']) . " timetable generated: {$r['placed']} entries placed.";
        if ($r['unplaced']) {
            return back()->with('success', $msg)->withErrors(['kind' => 'Could not place: ' . implode(', ', $r['unplaced']) . ' (add rooms or slots).']);
        }
        return back()->with('success', $msg);
    }

    // ---------- F35 ----------
    public function seatPlans(Request $request): View
    {
        $plans = SeatPlan::latest()->get();
        $plan = $plans->firstWhere('id', (int) $request->input('plan')) ?? $plans->first();
        $courses = CourseSection::orderBy('course_code')->get()->groupBy('course_code');
        $rooms = Room::where('is_active', true)->where('room_type', '!=', 'lab')->orderByDesc('capacity')->get();
        return view('facilities.seatplans', compact('plans', 'plan', 'courses', 'rooms'));
    }

    public function generateSeatPlan(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:150'], 'exam_date' => ['required', 'date'], 'start_time' => ['required', 'date_format:H:i'],
            'courses' => ['required', 'array', 'min:1'], 'rooms' => ['required', 'array', 'min:1'], 'cols' => ['required', 'integer', 'between:2,12'],
        ]);
        $groups = [];
        foreach (CourseSection::whereIn('course_code', $v['courses'])->orderBy('section')->get() as $s) {
            for ($i = 1; $i <= $s->enrolled; $i++) {
                $groups[$s->course_code][] = sprintf('%s-%s-%03d', $s->course_code, $s->section, $i);
            }
        }
        $rooms = Room::whereIn('id', $v['rooms'])->orderByDesc('capacity')->get()->map(fn ($r) => ['code' => $r->room_code, 'capacity' => $r->capacity])->all();
        $layout = SeatPlanGenerator::generate($groups, $rooms, (int) $v['cols']);
        $plan = SeatPlan::create(['title' => $v['title'], 'exam_date' => $v['exam_date'], 'start_time' => $v['start_time'], 'layout' => $layout, 'created_by' => $request->user()->id]);
        AuditLogger::record('seatplan.generated', $plan, ['unseated' => $layout['unseated']]);
        $msg = 'Seat plan generated.';
        if ($layout['unseated'] > 0) {
            return redirect()->route('seatplans.index', ['plan' => $plan->id])->with('success', $msg)->withErrors(['rooms' => "{$layout['unseated']} students have no seat. Add more rooms."]);
        }
        return redirect()->route('seatplans.index', ['plan' => $plan->id])->with('success', $msg);
    }
}
