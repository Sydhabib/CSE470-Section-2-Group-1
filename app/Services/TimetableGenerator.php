<?php

namespace App\Services;

use App\Models\CourseSection;
use App\Models\Room;
use App\Models\TimetableEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// F34: greedy constraint solver.
// Class timetable: biggest sections first; each section gets its weekly sessions on a day pair
// in one time slot, in the smallest room that fits, with no room clash and no faculty clash.
// Exam timetable: one exam per course (sections together); courses of the same faculty never share a slot;
// the rooms used in a slot must seat everyone.
class TimetableGenerator
{
    public const DAY_PAIRS = [['Sun', 'Tue'], ['Mon', 'Wed'], ['Sat', 'Thu']];
    public const SLOTS = [['08:00', '09:20'], ['09:30', '10:50'], ['11:00', '12:20'], ['12:30', '13:50'], ['14:00', '15:20'], ['15:30', '16:50']];
    public const EXAM_SLOTS = [['09:00', '11:00'], ['14:00', '16:00']];

    public static function generateClasses(): array
    {
        $sections = CourseSection::orderByDesc('enrolled')->get();
        $rooms = Room::where('is_active', true)->orderBy('capacity')->get();
        $roomBusy = [];    // "Sun|08:00|roomId" => true
        $facultyBusy = []; // "Sun|08:00|name" => true
        $entries = [];
        $unplaced = [];
        foreach ($sections as $s) {
            $placed = false;
            $types = $s->needs_lab ? ['lab'] : ['classroom', 'auditorium'];
            foreach (self::DAY_PAIRS as $pair) {
                $days = array_slice($pair, 0, max(1, min(2, $s->sessions_per_week)));
                foreach (self::SLOTS as [$st, $en]) {
                    if (collect($days)->contains(fn ($d) => isset($facultyBusy["{$d}|{$st}|{$s->faculty_name}"]))) {
                        continue;
                    }
                    $room = $rooms->first(fn ($r) => in_array($r->room_type, $types, true) && $r->capacity >= $s->enrolled
                        && !collect($days)->contains(fn ($d) => isset($roomBusy["{$d}|{$st}|{$r->id}"])));
                    if (!$room) {
                        continue;
                    }
                    foreach ($days as $d) {
                        $roomBusy["{$d}|{$st}|{$room->id}"] = true;
                        $facultyBusy["{$d}|{$st}|{$s->faculty_name}"] = true;
                        $entries[] = ['kind' => 'class', 'course_section_id' => $s->id, 'room_id' => $room->id, 'day' => $d, 'start_time' => $st, 'end_time' => $en];
                    }
                    $placed = true;
                    break 2;
                }
            }
            if (!$placed) {
                $unplaced[] = $s->label();
            }
        }
        DB::transaction(function () use ($entries) {
            TimetableEntry::where('kind', 'class')->delete();
            foreach ($entries as $e) {
                TimetableEntry::create($e);
            }
        });
        return ['placed' => count($entries), 'unplaced' => $unplaced];
    }

    public static function generateExams(string $startDate, int $days = 6): array
    {
        $courses = CourseSection::get()->groupBy('course_code')->map(fn ($g) => [
            'code' => $g->first()->course_code,
            'sections' => $g,
            'students' => $g->sum('enrolled'),
            'faculty' => $g->pluck('faculty_name')->unique()->all(),
        ])->sortByDesc('students')->values();
        $rooms = Room::where('is_active', true)->where('room_type', '!=', 'lab')->orderByDesc('capacity')->get();
        $slotList = [];
        $date = Carbon::parse($startDate);
        while (count($slotList) < $days * count(self::EXAM_SLOTS)) {
            if ($date->format('D') !== 'Fri') { // no exams on Friday
                foreach (self::EXAM_SLOTS as $s) {
                    $slotList[] = [$date->toDateString(), $s[0], $s[1]];
                }
            }
            $date->addDay();
        }
        $slotRoomsLeft = [];
        $slotFaculty = [];
        $entries = [];
        $unplaced = [];
        foreach ($courses as $c) {
            $done = false;
            foreach ($slotList as $i => [$d, $st, $en]) {
                if (array_intersect($c['faculty'], $slotFaculty[$i] ?? [])) {
                    continue;
                }
                $free = $slotRoomsLeft[$i] ?? $rooms->all();
                $need = $c['students'];
                $use = [];
                foreach ($free as $r) {
                    if ($need <= 0) {
                        break;
                    }
                    $use[] = $r;
                    $need -= $r->capacity;
                }
                if ($need > 0) {
                    continue;
                }
                $slotRoomsLeft[$i] = array_values(array_udiff($free, $use, fn ($a, $b) => $a->id <=> $b->id));
                $slotFaculty[$i] = array_merge($slotFaculty[$i] ?? [], $c['faculty']);
                $left = $c['sections']->values();
                foreach ($use as $k => $r) {
                    $sec = $left[min($k, $left->count() - 1)];
                    $entries[] = ['kind' => 'exam', 'course_section_id' => $sec->id, 'room_id' => $r->id, 'exam_date' => $d, 'start_time' => $st, 'end_time' => $en];
                }
                $done = true;
                break;
            }
            if (!$done) {
                $unplaced[] = $c['code'];
            }
        }
        DB::transaction(function () use ($entries) {
            TimetableEntry::where('kind', 'exam')->delete();
            foreach ($entries as $e) {
                TimetableEntry::create($e);
            }
        });
        return ['placed' => count($entries), 'unplaced' => $unplaced];
    }
}
