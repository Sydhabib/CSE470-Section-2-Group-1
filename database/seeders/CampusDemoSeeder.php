<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\AttendanceSession;
use App\Models\ClubProposal;
use App\Models\ConsultationSlot;
use App\Models\CourseSection;
use App\Models\DriverShift;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\MaintenanceReport;
use App\Models\Message;
use App\Models\Notice;
use App\Models\Question;
use App\Models\Rental;
use App\Models\RentalDispute;
use App\Models\Resource;
use App\Models\RolePermission;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SafetyReport;
use App\Models\ShuttleRoute;
use App\Models\TransitAlert;
use App\Models\TutorProfile;
use App\Models\TutoringSession;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\EscrowService;
use App\Services\ExamEngine;
use App\Services\LedgerService;
use App\Services\RentalService;
use App\Services\TimetableGenerator;
use App\Services\TrustScoreService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// Demo data for every module so each feature page has something to show.
// All accounts use the password "password123".
class CampusDemoSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- users ----------
        User::query()->update(['is_verified' => true, 'email_verified_at' => now()]);
        User::where('email', 'admin@campussphere.edu')->update(['department' => 'Administration']);
        User::where('email', 'faculty@campussphere.edu')->update(['department' => 'CSE', 'student_id' => 'ARF', 'id_status' => 'approved']);
        User::where('email', 'habib@campussphere.edu')->update(['department' => 'CSE', 'student_id' => '22201739', 'id_status' => 'approved']);
        User::where('email', 'tutor@campussphere.edu')->update(['department' => 'CSE', 'id_status' => 'approved']);
        $mk = fn ($email, $name, $role, $sid, $dept = 'CSE', $id = 'approved') => User::updateOrCreate(['email' => $email], [
            'name' => $name, 'role' => $role, 'student_id' => $sid, 'department' => $dept, 'password' => 'password123',
            'is_verified' => true, 'email_verified_at' => now(), 'id_status' => $id]);
        $farzana = $mk('farzana@campussphere.edu', 'Farzana Rahman Prity', 'student', '23301614');
        $ornob = $mk('ornob@campussphere.edu', 'Dilsad Reza Ornob', 'tutor', '22299159');
        $nazifa = $mk('nazifa@campussphere.edu', 'Nazifa Islam Mouly', 'student', '21201608');
        $rafi = $mk('rafi@campussphere.edu', 'Rafi Ahmed', 'student', '22101055', 'EEE', 'pending');
        $mk('nazmul@campussphere.edu', 'Nazmul Islam', 'faculty', 'NIS');
        $driver1 = $mk('driver1@campussphere.edu', 'Karim Mia', 'driver', 'DRV-101', 'Transport');
        $driver2 = $mk('driver2@campussphere.edu', 'Jamal Uddin', 'driver', 'DRV-102', 'Transport');
        $admin = User::where('email', 'admin@campussphere.edu')->first();
        $habib = User::where('email', 'habib@campussphere.edu')->first();
        $faculty = User::where('email', 'faculty@campussphere.edu')->first();
        $tutorUser = User::where('email', 'tutor@campussphere.edu')->first();

        // ---------- F3 matrix ----------
        foreach (config('campussphere.default_permissions') as $role => $perms) {
            foreach ($perms as $perm) {
                RolePermission::firstOrCreate(['role' => $role, 'permission' => $perm]);
            }
        }

        // ---------- F48 wallets ----------
        foreach (User::all() as $u) {
            LedgerService::welcome($u);
        }

        // ---------- rooms (extra) ----------
        foreach ([['UB-201', 'University Building', 'classroom', 60], ['UB-305', 'University Building', 'classroom', 50], ['UB-710L', 'University Building', 'lab', 40], ['UB-902', 'University Building', 'classroom', 80]] as [$code, $b, $t, $c]) {
            Room::updateOrCreate(['room_code' => $code], ['building' => $b, 'room_type' => $t, 'capacity' => $c, 'is_active' => true]);
        }
        // past bookings for the utilization dashboard (F54)
        $rooms = Room::where('is_active', true)->get();
        for ($d = 1; $d <= 12; $d++) {
            $date = now()->subDays($d);
            if ($date->format('D') === 'Fri') {
                continue;
            }
            foreach ($rooms as $i => $room) {
                if (($d + $i) % 3 === 0) {
                    continue;
                }
                $slot = TimetableGenerator::SLOTS[($d + $i) % 6];
                RoomBooking::firstOrCreate(['room_id' => $room->id, 'booking_date' => $date->toDateString(), 'start_time' => $slot[0]],
                    ['booked_by' => $faculty->id, 'course_or_event' => 'Regular class', 'attendee_count' => (int) round($room->capacity * 0.7), 'end_time' => $slot[1], 'status' => 'confirmed']);
            }
        }

        // ---------- Module 2: resources and rentals ----------
        $book = Resource::firstOrCreate(['title' => 'Data Structures (Goodrich, 6th ed.)'], ['owner_id' => $farzana->id, 'category' => 'textbook', 'course_code' => 'CSE220',
            'description' => 'Clean copy, a few pencil notes in chapter 7.', 'condition' => 'good', 'item_value' => 1200, 'daily_fee' => 15, 'quantity' => 2]);
        $calc = Resource::firstOrCreate(['title' => 'Casio fx-991EX calculator'], ['owner_id' => $ornob->id, 'category' => 'calculator', 'course_code' => 'MAT110',
            'description' => 'Works perfectly. Cover included.', 'condition' => 'new', 'item_value' => 1800, 'daily_fee' => 20, 'quantity' => 1]);
        Resource::firstOrCreate(['title' => 'Arduino Uno starter kit'], ['owner_id' => $habib->id, 'category' => 'lab_gear', 'course_code' => 'CSE360',
            'description' => 'Board, breadboard, jumper wires, sensors.', 'condition' => 'fair', 'item_value' => 2500, 'daily_fee' => 40, 'quantity' => 1]);
        Resource::firstOrCreate(['title' => 'Software Engineering (Sommerville, 10th ed.)'], ['owner_id' => $nazifa->id, 'category' => 'textbook', 'course_code' => 'CSE470',
            'description' => 'The CSE470 course book.', 'condition' => 'good', 'item_value' => 1500, 'daily_fee' => 15, 'quantity' => 1]);
        if (Rental::count() === 0) {
            $this->rental($book, $habib, -10, -6, 'closed', 0);       // clean, released
            $this->rental($calc, $nazifa, -5, -2, 'disputed', 20);    // damaged on return, waiting for arbitration
            $this->rental($book, $nazifa, 1, 3, 'approved', null);    // ready for handover
            $q = RentalService::quote($calc, $habib, now()->addDays(4)->toDateString(), now()->addDays(6)->toDateString());
            Rental::create(['resource_id' => $calc->id, 'borrower_id' => $habib->id, 'start_date' => now()->addDays(4), 'end_date' => now()->addDays(6),
                'days' => $q['days'], 'rental_fee' => $q['rental_fee'], 'deposit_amount' => $q['deposit'], 'status' => 'requested']);
        }

        // ---------- Module 3: tutoring ----------
        $p1 = TutorProfile::updateOrCreate(['user_id' => $ornob->id], ['subjects' => 'Data Structures, Algorithms', 'course_codes' => 'CSE220, CSE221', 'bio' => 'CSE senior, ICPC regional finalist.', 'session_fee' => 50]);
        $p2 = TutorProfile::updateOrCreate(['user_id' => $tutorUser->id], ['subjects' => 'Discrete Mathematics, Linear Algebra', 'course_codes' => 'MAT216, CSE230', 'bio' => 'Teaching assistant for MAT216.', 'session_fee' => 30]);
        $p3 = TutorProfile::updateOrCreate(['user_id' => $farzana->id], ['subjects' => 'Software Engineering, UML', 'course_codes' => 'CSE470', 'bio' => 'Happy to help with diagrams and SRS.', 'session_fee' => 0]);
        if ($p1->slots()->doesntExist()) {
            $p1->slots()->createMany([['day' => 'Sun', 'start_time' => '16:00', 'end_time' => '17:00'], ['day' => 'Tue', 'start_time' => '16:00', 'end_time' => '17:00'], ['day' => 'Thu', 'start_time' => '18:00', 'end_time' => '19:30']]);
            $p2->slots()->createMany([['day' => 'Mon', 'start_time' => '15:00', 'end_time' => '16:00'], ['day' => 'Wed', 'start_time' => '15:00', 'end_time' => '16:00']]);
            $p3->slots()->createMany([['day' => 'Sat', 'start_time' => '11:00', 'end_time' => '12:00']]);
            foreach ([[$habib, 5, 'Very clear on AVL rotations.'], [$nazifa, 4, 'Helpful, a bit fast.'], [$rafi, 4, null]] as $i => [$st, $rating, $fb]) {
                TutoringSession::create(['tutor_profile_id' => $p1->id, 'student_id' => $st->id, 'tutor_slot_id' => $p1->slots()->first()->id,
                    'starts_at' => now()->subWeeks($i + 1)->setTime(16, 0), 'topic' => 'Trees', 'status' => 'completed', 'rating' => $rating, 'feedback' => $fb]);
            }
            TutoringSession::create(['tutor_profile_id' => $p2->id, 'student_id' => $habib->id, 'starts_at' => now()->next('Mon')->setTime(15, 0), 'topic' => 'Graph theory', 'status' => 'pending']);
            TutoringSession::create(['tutor_profile_id' => $p1->id, 'student_id' => $farzana->id, 'starts_at' => now()->next('Tue')->setTime(16, 0), 'topic' => 'Heaps', 'status' => 'confirmed']);
            $p1->update(['avg_rating' => 4.3, 'rating_count' => 3]);
        }

        // ---------- Module 4: question bank (Nazifa's sample + more) and an exam ----------
        if (Question::count() === 0) {
            $q = fn ($topic, $lo, $diff, $type, $prompt, $options, $answer, $kw, $pts) => Question::create(['creator_id' => $faculty->id, 'course_code' => 'CSE470',
                'topic' => $topic, 'learning_outcome' => $lo, 'difficulty' => $diff, 'question_type' => $type, 'prompt' => $prompt, 'options' => $options,
                'correct_answer' => ['value' => $answer], 'rubric_keywords' => $kw, 'max_points' => $pts]);
            $q('Agile', 'LO1', 'easy', 'mcq', 'Which Scrum event happens at the end of a sprint?', ['Sprint Review', 'Daily Scrum', 'Backlog', 'Standup'], 'Sprint Review', [], 5);
            $q('UML', 'LO1', 'easy', 'mcq', 'Which UML diagram shows object interactions over time?', ['Sequence diagram', 'Class diagram', 'ER diagram', 'Gantt chart'], 'Sequence diagram', [], 5);
            $q('Testing', 'LO2', 'medium', 'multi_select', 'Select all kinds of black-box testing.', ['Boundary value', 'Equivalence partition', 'Statement coverage', 'Decision table'], ['Boundary value', 'Equivalence partition', 'Decision table'], [], 10);
            $q('Design', 'LO2', 'medium', 'short_answer', 'What is the purpose of the Singleton pattern?', [], 'Ensure a class has only one instance with a global access point', ['one instance', 'global', 'access'], 10);
            $q('Process', 'LO3', 'hard', 'essay', 'Explain why version control matters in team projects.', [], 'Version control tracks changes lets teams collaborate merge branches and revert mistakes', ['track', 'collaborate', 'branch', 'merge', 'revert'], 15);
            $q('Agile', 'LO1', 'easy', 'mcq', 'Who owns the product backlog?', ['Product Owner', 'Scrum Master', 'Developers', 'Stakeholders'], 'Product Owner', [], 5);
            $q('MVC', 'LO2', 'easy', 'mcq', 'In MVC, which part handles the HTTP request first?', ['Controller', 'Model', 'View', 'Database'], 'Controller', [], 5);
            $q('Design', 'LO2', 'medium', 'short_answer', 'What problem does the Observer pattern solve?', [], 'Notify many dependent objects automatically when one subject changes state', ['notify', 'subject', 'observers', 'change'], 10);
            $q('Testing', 'LO3', 'hard', 'code', 'Write a function that returns the factorial of n.', [], 'def fact(n): return 1 if n <= 1 else n * fact(n - 1)', ['return', 'n'], 10);
        }
        if (Exam::count() === 0) {
            $exam = Exam::create(['creator_id' => $faculty->id, 'title' => 'CSE470 Quiz 2 (Design & Testing)', 'course_code' => 'CSE470', 'duration_minutes' => 20,
                'rules' => ['difficulty_quotas' => ['easy' => 2, 'medium' => 2, 'hard' => 2]],
                'question_ids' => ExamEngine::selectQuestions(Question::all(), ['difficulty_quotas' => ['easy' => 2, 'medium' => 2, 'hard' => 2]]), 'shuffle_questions' => true, 'shuffle_options' => true]);
            // three graded attempts; two code answers are copies with renamed variables (F29 finds them)
            $copyA = "def fact(n):\n    # recursive\n    if n <= 1:\n        return 1\n    return n * fact(n - 1)";
            $copyB = "def factorial(x):\n    if x <= 1:\n        return 1\n    return x * factorial(x - 1)  # copied";
            foreach ([[$habib, $copyA, 3, 'Ensure a class has only one instance and give global access to it', 'Version control lets the team track every change, work on branches, merge them and revert mistakes.'],
                      [$nazifa, $copyB, 0, 'It makes one object', 'It keeps history.'],
                      [$farzana, "def f(k):\n    r = 1\n    for i in range(2, k + 1):\n        r *= i\n    return r", 1, 'Only one instance exists with a global access point', 'Teams collaborate and can revert and merge code safely using branches.']] as [$st, $code, $tabs, $short, $essay]) {
                [$attempt] = ExamEngine::startOrResume($exam, $st);
                $answers = [];
                foreach (Question::whereIn('id', $exam->question_ids)->get() as $qq) {
                    $answers[(string) $qq->id] = match ($qq->question_type) {
                        'mcq' => $st->id === $nazifa->id ? $qq->options[1] : $qq->answerKey(),
                        'multi_select' => $st->id === $farzana->id ? ['Boundary value', 'Statement coverage'] : ['Boundary value', 'Equivalence partition', 'Decision table'],
                        'code' => $code,
                        'essay' => $essay,
                        default => $short,
                    };
                }
                ExamEngine::autosave($attempt, $answers);
                $attempt->update(['tab_switches' => $tabs]);
                for ($t = 0; $t < $tabs; $t++) {
                    $attempt->events()->create(['type' => 'tab_hidden', 'meta' => 'demo']);
                }
                ExamEngine::submit($attempt);
            }
            $nz = ExamAttempt::where('student_id', $nazifa->id)->first();
            $nz->regrades()->create(['student_id' => $nazifa->id, 'question_id' => null, 'reason' => 'I think my essay answer covered the key idea of history and should get more marks.']);
        }

        // ---------- Module 5 ----------
        if (CourseSection::count() === 0) {
            foreach ([['CSE470', '01', 'Software Engineering', 'Dr. Arif Rahman', 45, 2, false], ['CSE470', '02', 'Software Engineering', 'Nazmul Islam', 40, 2, false],
                      ['CSE220', '01', 'Data Structures', 'Nazmul Islam', 55, 2, false], ['CSE220L', '01', 'Data Structures Lab', 'Nazmul Islam', 35, 1, true],
                      ['MAT216', '03', 'Linear Algebra', 'Dr. Arif Rahman', 60, 2, false], ['CSE360', '01', 'Microprocessors', 'Dr. Arif Rahman', 38, 2, false]] as [$c, $s, $t, $f, $e, $w, $lab]) {
                CourseSection::create(['course_code' => $c, 'section' => $s, 'title' => $t, 'faculty_name' => $f, 'faculty_id' => User::where('name', $f)->value('id'), 'enrolled' => $e, 'sessions_per_week' => $w, 'needs_lab' => $lab]);
            }
            TimetableGenerator::generateClasses();
            TimetableGenerator::generateExams(now()->addWeeks(2)->toDateString());
        }
        if (Asset::count() === 0) {
            $prj = Asset::create(['asset_tag' => 'AV-PRJ-01', 'name' => 'Epson projector', 'category' => 'projector', 'daily_late_fee' => 50, 'replacement_value' => 45000]);
            Asset::create(['asset_tag' => 'AV-MIC-02', 'name' => 'Wireless mic set', 'category' => 'microphone', 'daily_late_fee' => 30, 'replacement_value' => 12000]);
            Asset::create(['asset_tag' => 'AV-CAM-01', 'name' => 'Sony camcorder', 'category' => 'camera', 'daily_late_fee' => 80, 'replacement_value' => 60000]);
            $lap = Asset::create(['asset_tag' => 'IT-LAP-07', 'name' => 'Dell laptop', 'category' => 'laptop', 'daily_late_fee' => 60, 'replacement_value' => 70000]);
            AssetLoan::create(['asset_id' => $prj->id, 'borrower_id' => $habib->id, 'issued_by' => $admin->id, 'issued_at' => now()->subDays(4), 'due_at' => now()->subDays(2)]);
            $prj->update(['status' => 'on_loan']);
            AssetLoan::create(['asset_id' => $lap->id, 'borrower_id' => $farzana->id, 'issued_by' => $admin->id, 'issued_at' => now()->subHours(3), 'due_at' => now()->addDay()]);
            $lap->update(['status' => 'on_loan']);
        }
        if (ConsultationSlot::count() === 0) {
            foreach ([1, 2, 3] as $d) {
                $slot = ConsultationSlot::create(['faculty_id' => $faculty->id, 'slot_date' => now()->addDays($d)->toDateString(), 'start_time' => '14:00', 'end_time' => '14:30', 'location' => 'UB 4F, room 4017', 'capacity' => 2]);
            }
            $slot->bookings()->create(['student_id' => $habib->id, 'purpose' => 'Discuss CSE470 project feedback']);
        }
        if (MaintenanceReport::count() === 0) {
            $off = Room::where('room_code', '07A-08C')->first();
            MaintenanceReport::create(['reporter_id' => $habib->id, 'room_id' => $off?->id, 'category' => 'electrical', 'severity' => 'critical', 'description' => 'Two ceiling lights sparked and the main switch is burnt.', 'status' => 'assigned', 'assigned_to' => $admin->id]);
            MaintenanceReport::create(['reporter_id' => $farzana->id, 'location_text' => 'UB 7th floor washroom', 'category' => 'plumbing', 'severity' => 'medium', 'description' => 'Tap keeps leaking water all day.']);
        }
        if (AttendanceSession::count() === 0) {
            $s = AttendanceSession::create(['title' => 'CSE470-02 lecture (demo)', 'kind' => 'class', 'course_section_id' => CourseSection::where('course_code', 'CSE470')->where('section', '02')->value('id'),
                'created_by' => $faculty->id, 'token' => Str::random(32), 'expires_at' => now()->subHour()]);
            foreach ([$habib, $farzana, $nazifa] as $u) {
                $s->records()->create(['user_id' => $u->id, 'method' => 'qr']);
            }
        }

        // ---------- Module 6: transit (real Dhaka coordinates around the BRAC University Merul Badda campus) ----------
        if (ShuttleRoute::count() === 0) {
            $r1 = ShuttleRoute::create(['code' => 'R1', 'name' => 'Uttara - Campus', 'color' => '#2563eb', 'avg_speed_kmh' => 20]);
            foreach ([['Uttara House Building', 23.8740, 90.4007, 0], ['Airport', 23.8513, 90.4086, 9], ['Khilkhet', 23.8292, 90.4206, 18], ['Kuril Bishwa Road', 23.8166, 90.4232, 24], ['Notun Bazar', 23.7973, 90.4232, 33], ['BRAC University (Merul Badda)', 23.7730, 90.4254, 44]] as $i => [$n, $la, $ln, $m]) {
                $r1->stops()->create(['seq' => $i + 1, 'name' => $n, 'lat' => $la, 'lng' => $ln, 'minutes_from_start' => $m]);
            }
            foreach (['07:00', '08:30', '13:00', '16:30'] as $t) {
                $r1->departures()->create(['departure_time' => $t]);
            }
            $r2 = ShuttleRoute::create(['code' => 'R2', 'name' => 'Mohakhali - Campus', 'color' => '#dc2626', 'avg_speed_kmh' => 18]);
            foreach ([['Mohakhali Bus Terminal', 23.7781, 90.4057, 0], ['Gulshan 1', 23.7806, 90.4162, 8], ['Gulshan 2', 23.7925, 90.4078, 14], ['Badda Link Road', 23.7802, 90.4266, 22], ['BRAC University (Merul Badda)', 23.7730, 90.4254, 28]] as $i => [$n, $la, $ln, $m]) {
                $r2->stops()->create(['seq' => $i + 1, 'name' => $n, 'lat' => $la, 'lng' => $ln, 'minutes_from_start' => $m]);
            }
            foreach (['07:30', '09:00', '14:00', '17:00'] as $t) {
                $r2->departures()->create(['departure_time' => $t]);
            }
            $v1 = Vehicle::create(['plate' => 'DHAKA-METRO-BA-11-2045', 'capacity' => 40, 'shuttle_route_id' => $r1->id, 'lat' => 23.8292, 'lng' => 90.4206, 'speed_kmh' => 22, 'last_ping_at' => now(), 'occupancy' => 27]);
            $v2 = Vehicle::create(['plate' => 'DHAKA-METRO-BA-14-7781', 'capacity' => 30, 'shuttle_route_id' => $r2->id, 'lat' => 23.7925, 'lng' => 90.4078, 'speed_kmh' => 15, 'last_ping_at' => now(), 'occupancy' => 28]);
            Vehicle::create(['plate' => 'DHAKA-METRO-BA-12-3310', 'capacity' => 40, 'status' => 'idle', 'occupancy' => 0]);
            DriverShift::create(['driver_id' => $driver1->id, 'vehicle_id' => $v1->id, 'shuttle_route_id' => $r1->id, 'shift_date' => now()->toDateString(), 'start_time' => '06:30', 'end_time' => '23:30']);
            DriverShift::create(['driver_id' => $driver2->id, 'vehicle_id' => $v2->id, 'shuttle_route_id' => $r2->id, 'shift_date' => now()->toDateString(), 'start_time' => '07:00', 'end_time' => '15:00']);
            TransitAlert::create(['shuttle_route_id' => $r2->id, 'type' => 'delay', 'message' => 'Heavy traffic at Gulshan 2 circle', 'delay_minutes' => 10, 'created_by' => $admin->id]);
        }

        // ---------- Module 7 ----------
        if (Notice::count() === 0) {
            Notice::create(['author_id' => $admin->id, 'title' => 'Midterm seat plans are published', 'body' => 'Check the seat plan page before your exam. Bring your ID card.', 'priority' => 'important']);
            Notice::create(['author_id' => $faculty->id, 'title' => 'CSE470 project demo schedule', 'body' => 'Each group gets 10 minutes. Book a consultation slot if you need feedback first.', 'audience_role' => 'student', 'audience_department' => 'CSE']);
            Notice::create(['author_id' => $admin->id, 'title' => 'Driver briefing on Sunday 7:00', 'body' => 'All drivers meet at the transport office.', 'audience_role' => 'driver', 'priority' => 'urgent']);
        }
        if (SafetyReport::count() === 0) {
            SafetyReport::create(['reporter_id' => $farzana->id, 'category' => 'unsafe_facility', 'location' => 'Stairs near UB 5F', 'description' => 'The stair light has been off for a week and it is dark in the evening.']);
            SafetyReport::create(['reporter_id' => $nazifa->id, 'reported_user_id' => $rafi->id, 'category' => 'misconduct', 'is_anonymous' => true, 'description' => 'Kept the borrowed lab kit for two weeks and refuses to reply.']);
        }
        if (ClubProposal::count() === 0) {
            $p = ClubProposal::create(['proposer_id' => $habib->id, 'club_name' => 'BRACU Computer Club', 'event_title' => 'Laravel workshop', 'description' => 'Hands-on Laravel workshop for juniors, building a small MVC app in two hours.',
                'event_date' => now()->addDays(12), 'start_time' => '14:00', 'end_time' => '16:00', 'room_id' => Room::where('room_code', 'UB-201')->value('id'), 'expected_attendees' => 50, 'budget' => 3000]);
            ClubProposal::create(['proposer_id' => $farzana->id, 'club_name' => 'BRACU Robotics Club', 'event_title' => 'Line follower contest', 'description' => 'Inter-university line follower robot contest in the auditorium.',
                'event_date' => now()->addDays(20), 'start_time' => '10:00', 'end_time' => '15:00', 'room_id' => Room::where('room_code', '04C-01A')->value('id'), 'expected_attendees' => 200, 'budget' => 25000, 'status' => 'advisor_approved']);
        }
        if (Message::count() === 0 && ($r = Rental::where('status', 'approved')->first())) {
            Message::create(['thread_type' => 'rental', 'thread_id' => $r->id, 'sender_id' => $r->borrower_id, 'body' => 'Can we meet at the library entrance at 2 pm?']);
            Message::create(['thread_type' => 'rental', 'thread_id' => $r->id, 'sender_id' => $r->resource->owner_id, 'body' => 'Yes, see you there. Bring your PIN.']);
        }

        foreach (User::all() as $u) {
            TrustScoreService::recompute($u, 'seed');
        }
    }

    // a rental in a given state, going through the same services as the app
    private function rental(Resource $res, User $borrower, int $fromDay, int $toDay, string $state, ?int $damage): void
    {
        $start = now()->addDays($fromDay)->toDateString();
        $end = now()->addDays($toDay)->toDateString();
        $q = RentalService::quote($res, $borrower, $start, $end);
        $r = Rental::create(['resource_id' => $res->id, 'borrower_id' => $borrower->id, 'start_date' => $start, 'end_date' => $end, 'days' => $q['days'],
            'rental_fee' => $q['rental_fee'], 'deposit_amount' => $q['deposit'], 'status' => 'approved', 'handover_pin' => RentalService::newPin(), 'return_pin' => RentalService::newPin()]);
        if ($state === 'approved') {
            return;
        }
        $ok = array_fill_keys(array_keys(config('campussphere.inspection_checklist')), true);
        $r->inspections()->create(['stage' => 'pre', 'inspector_id' => $res->owner_id, 'checklist' => $ok, 'overall_condition' => $res->condition, 'sha256' => hash('sha256', 'pre' . $r->id), 'phash' => 'f0f0e0c0c0e0f0ff']);
        EscrowService::holdForRental($r);
        $r->update(['status' => 'active', 'handed_over_at' => now()->addDays($fromDay)]);
        $post = $damage ? array_merge($ok, ['cover' => false, 'function' => false]) : $ok;
        $r->inspections()->create(['stage' => 'post', 'inspector_id' => $res->owner_id, 'checklist' => $post, 'overall_condition' => $damage ? 'damaged' : $res->condition,
            'notes' => $damage ? 'Screen cracked, two keys stuck.' : null, 'sha256' => hash('sha256', 'post' . $r->id), 'phash' => $damage ? '0f1f3c78e0c18307' : 'f0f0e0c0c0e0f0fd']);
        $r->update(['status' => 'returned', 'returned_at' => now()->addDays($toDay)]);
        if ($state === 'closed') {
            EscrowService::releaseNormally($r->fresh('escrow')->escrow);
            $r->update(['status' => 'closed', 'closed_at' => now()->addDays($toDay)]);
        } else {
            $d = RentalDispute::create(['rental_id' => $r->id, 'raised_by' => $res->owner_id, 'reason' => 'Automatic: return inspection found a problem (Major visible change, condition damaged).', 'claimed_amount' => $r->deposit_amount]);
            $d->events()->create(['action' => 'opened', 'note' => 'Opened by the system after the return inspection.']);
            $d->events()->create(['actor_id' => $borrower->id, 'action' => 'comment', 'note' => 'The screen already had a scratch when I got it.']);
            $r->update(['status' => 'disputed']);
        }
    }
}
