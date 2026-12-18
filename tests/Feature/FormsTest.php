<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\AttendanceSession;
use App\Models\ClubProposal;
use App\Models\ConsultationSlot;
use App\Models\CourseSection;
use App\Models\MaintenanceReport;
use App\Models\Rental;
use App\Models\Room;
use App\Models\SafetyReport;
use App\Models\ShuttleRoute;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Submits every main form once with normal input and checks nothing crashes and the expected row appears.
class FormsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function u(string $name): User
    {
        return User::where('email', "{$name}@campussphere.edu")->first();
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('p.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAgAAAAICAIAAABLbSncAAAAEklEQVR4nGP4z8CAFWEXHbQSACj/P8Fu7N9hAAAAAElFTkSuQmCC'));
    }

    private function ok($response): void
    {
        $this->assertLessThan(400, $response->getStatusCode(), (string) $response->exception?->getMessage());
        $response->assertSessionHasNoErrors();
    }

    public function test_all_main_forms(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->u('admin');
        $fac = $this->u('faculty');
        $habib = $this->u('habib');
        $rafi = $this->u('rafi');

        // module 1
        $this->ok($this->actingAs($rafi)->post('/account/id', ['student_id' => '22101099', 'id_card' => $this->png()]));
        $this->assertSame('pending', $rafi->fresh()->id_status);
        $this->ok($this->actingAs($admin)->patch("/admin/id-verification/{$rafi->id}", ['decision' => 'approved']));
        $grid = collect(config('campussphere.default_permissions'))->map(fn ($perms) => array_fill_keys($perms, 1))->all();
        $grid['student']['exams.take'] = 1;
        $this->ok($this->actingAs($admin)->put('/admin/permissions', ['grid' => $grid]));
        $this->ok($this->actingAs($admin)->post("/admin/users/{$rafi->id}/flag", ['reason' => 'Late returns again', 'severity' => 'high']));
        $this->ok($this->actingAs($admin)->patch("/admin/users/{$rafi->id}/role", ['role' => 'tutor']));

        // module 2
        $this->ok($this->actingAs($habib)->post('/resources', ['title' => 'Physics lab coat', 'category' => 'lab_gear', 'condition' => 'good', 'item_value' => 600, 'daily_fee' => 10, 'quantity' => 1]));
        $this->ok($this->actingAs($habib)->get('/resources/1?start=' . now()->addDay()->toDateString() . '&end=' . now()->addDays(9)->toDateString()));

        // module 3
        $this->ok($this->actingAs($habib)->post('/tutors/me', ['subjects' => 'Physics', 'session_fee' => 0]));
        $this->ok($this->actingAs($habib)->post('/tutors/me/slots', ['day' => 'Mon', 'start_time' => '10:00', 'end_time' => '11:00']));
        $this->actingAs($habib)->post('/tutors/me/slots', ['day' => 'Mon', 'start_time' => '10:30', 'end_time' => '11:30'])->assertSessionHasErrors('start_time');

        // module 4
        $this->ok($this->actingAs($fac)->post('/exams/questions', ['course_code' => 'cse 470', 'topic' => 'MVC', 'learning_outcome' => 'lo2', 'difficulty' => 'easy', 'question_type' => 'mcq',
            'prompt' => 'Which layer holds business data?', 'options' => "Model\nView\nController", 'correct_answer' => 'Model', 'max_points' => 5]));
        $this->ok($this->actingAs($fac)->post('/exams/build', ['title' => 'Mini', 'course_code' => 'CSE470', 'duration_minutes' => 10, 'easy' => 1, 'medium' => 0, 'hard' => 0, 'shuffle_questions' => 1]));
        $attempt = \App\Models\ExamAttempt::where('status', 'graded')->first();
        $qid = $attempt->question_order[0];
        $this->ok($this->actingAs($fac)->post("/grading/attempts/{$attempt->id}/override", ['question_id' => $qid, 'points' => 1, 'reason' => 'Partial idea is right']));
        $this->ok($this->actingAs($fac)->post("/grading/attempts/{$attempt->id}/override", ['delta' => 2, 'reason' => 'Bonus for neat work']));
        $reg = \App\Models\RegradeRequest::first();
        $this->ok($this->actingAs($fac)->patch("/exams/regrades/{$reg->id}", ['decision' => 'rejected', 'response' => 'Marks are correct.']));
        $this->ok($this->actingAs($fac)->get('/grading/similarity?threshold=0.5'));

        // module 5
        $this->ok($this->actingAs($fac)->post('/facilities/sections', ['course_code' => 'CSE111', 'section' => '05', 'title' => 'Programming', 'faculty_name' => 'Dr. Arif Rahman', 'enrolled' => 30, 'sessions_per_week' => 2]));
        $this->ok($this->actingAs($fac)->post('/facilities/timetable', ['kind' => 'class']));
        $this->ok($this->actingAs($fac)->post('/facilities/timetable', ['kind' => 'exam', 'start_date' => now()->addWeeks(3)->toDateString(), 'days' => 6]));
        $this->ok($this->actingAs($fac)->post('/facilities/seat-plans', ['title' => 'Final', 'exam_date' => now()->addWeeks(3)->toDateString(), 'start_time' => '09:00', 'cols' => 6,
            'courses' => ['CSE470', 'CSE220'], 'rooms' => Room::where('room_type', '!=', 'lab')->where('is_active', true)->pluck('id')->all()]));
        $this->ok($this->actingAs($fac)->post('/facilities/attendance', ['title' => 'Lecture', 'kind' => 'class', 'minutes' => 10]));
        $s = AttendanceSession::latest('id')->first();
        $code = \App\Http\Controllers\AttendanceController::rotatingCode($s);
        $this->actingAs($habib)->get("/attend/{$s->token}?c={$code}")->assertSee('Present');
        $this->actingAs($rafi)->get("/attend/{$s->token}?c=wrongcode0")->assertSee('expired');
        $this->assertSame(1, $s->records()->count());
        $this->ok($this->actingAs($fac)->post('/facilities/consultations', ['slot_date' => now()->addDays(5)->toDateString(), 'start_time' => '10:00', 'end_time' => '10:30', 'location' => 'Room 1', 'capacity' => 1]));
        $slot = ConsultationSlot::latest('id')->first();
        $this->ok($this->actingAs($rafi)->post("/facilities/consultations/{$slot->id}/book", ['purpose' => 'Ask about grades']));
        $this->actingAs($habib)->post("/facilities/consultations/{$slot->id}/book", ['purpose' => 'Ask about project'])->assertSessionHasErrors('purpose'); // full
        $asset = Asset::where('status', 'available')->first();
        $this->ok($this->actingAs($admin)->post("/facilities/assets/{$asset->id}/issue", ['borrower_id' => $rafi->id, 'due_at' => now()->addDay()->format('Y-m-d H:i')]));
        $this->actingAs($admin)->post('/facilities/assets/' . Asset::where('status', 'available')->first()->id . '/issue', ['borrower_id' => $habib->id, 'due_at' => now()->addDay()->format('Y-m-d H:i')])
            ->assertSessionHasErrors('borrower_id'); // habib has an overdue projector
        $overdue = AssetLoan::whereNull('returned_at')->where('due_at', '<', now())->first();
        $this->ok($this->actingAs($admin)->patch("/facilities/assets/loans/{$overdue->id}/receive", ['return_condition' => 'good']));
        $this->assertGreaterThan(0, $overdue->fresh()->late_fee);
        $this->ok($this->actingAs($habib)->post('/facilities/maintenance', ['room_id' => Room::where('room_code', 'UB-305')->value('id'), 'category' => 'electrical', 'severity' => 'critical', 'description' => 'Projector socket is burning.']));
        $this->assertFalse(Room::where('room_code', 'UB-305')->first()->is_active);
        $this->ok($this->actingAs($admin)->patch('/facilities/maintenance/' . MaintenanceReport::latest('id')->value('id'), ['status' => 'resolved', 'resolution_note' => 'Socket replaced']));
        $this->assertTrue(Room::where('room_code', 'UB-305')->first()->is_active);

        // module 6
        $this->ok($this->actingAs($admin)->post('/transit/routes', ['code' => 'R9', 'name' => 'Test', 'color' => '#16a34a', 'avg_speed_kmh' => 20, 'stops' => "A, 23.80, 90.40, 0\nB, 23.78, 90.42, 10", 'departures' => '08:00, 12:00']));
        $this->assertSame(2, ShuttleRoute::where('code', 'R9')->first()->stops()->count());
        $v = Vehicle::first();
        $this->ok($this->actingAs($this->u('driver1'))->postJson("/transit/vehicles/{$v->id}/ping", ['lat' => 23.80, 'lng' => 90.42]));
        $this->ok($this->actingAs($this->u('driver1'))->post("/transit/vehicles/{$v->id}/board", ['boarded' => 3, 'alighted' => 2]));
        $this->actingAs($this->u('driver1'))->post("/transit/vehicles/{$v->id}/board", ['boarded' => 99, 'alighted' => 0])->assertSessionHasErrors('boarded');
        $this->ok($this->actingAs($admin)->post('/transit/shifts', ['driver_id' => $this->u('driver2')->id, 'vehicle_id' => Vehicle::where('status', 'idle')->value('id'), 'shift_date' => now()->addDay()->toDateString(), 'start_time' => '08:00', 'end_time' => '12:00']));
        $this->actingAs($admin)->post('/transit/shifts', ['driver_id' => $this->u('driver2')->id, 'vehicle_id' => Vehicle::first()->id, 'shift_date' => now()->addDay()->toDateString(), 'start_time' => '11:00', 'end_time' => '13:00'])->assertSessionHasErrors('start_time');
        $this->ok($this->actingAs($admin)->post('/transit/alerts', ['type' => 'emergency', 'message' => 'Road blocked by protest']));
        $this->assertTrue(\App\Models\Notice::where('priority', 'urgent')->where('body', 'Road blocked by protest')->exists());

        // module 7
        $this->ok($this->actingAs($habib)->post('/wallet/transfer', ['to' => $rafi->id, 'amount' => 25, 'memo' => 'Snacks']));
        $this->actingAs($habib)->post('/wallet/transfer', ['to' => $rafi->id, 'amount' => 99999, 'memo' => 'Too much'])->assertSessionHasErrors('amount');
        $rental = Rental::where('status', 'approved')->first();
        $this->ok($this->actingAs($rental->borrower)->post("/messages/rental/{$rental->id}", ['body' => 'On my way']));
        $this->actingAs($this->u('ornob'))->get("/messages/rental/{$rental->id}")->assertForbidden();
        $this->ok($this->actingAs($fac)->post('/notices', ['title' => 'Quiz moved', 'body' => 'Quiz 3 is moved to Monday.', 'audience_role' => 'student', 'priority' => 'important']));
        $this->ok($this->actingAs($habib)->post('/safety', ['category' => 'theft', 'description' => 'My bag was taken from the library desk.', 'location' => 'Library']));
        $rep = SafetyReport::whereNotNull('reported_user_id')->first();
        $this->ok($this->actingAs($admin)->patch("/safety/{$rep->id}", ['status' => 'upheld', 'severity' => 'medium']));
        $this->ok($this->actingAs($habib)->post('/clubs', ['club_name' => 'Chess Club', 'event_title' => 'Blitz night', 'description' => 'A friendly blitz chess tournament for all students.',
            'event_date' => now()->addDays(15)->toDateString(), 'start_time' => '15:00', 'end_time' => '17:00', 'expected_attendees' => 30, 'budget' => 0]));
        $club = ClubProposal::where('club_name', 'Chess Club')->first();
        $this->ok($this->actingAs($fac)->patch("/clubs/{$club->id}/review", ['decision' => 'approve']));
        $this->ok($this->actingAs($admin)->patch("/clubs/{$club->id}/review", ['decision' => 'approve']));
        $this->assertSame('approved', $club->fresh()->status);
        $robot = ClubProposal::where('status', 'advisor_approved')->first();
        $this->ok($this->actingAs($admin)->patch("/clubs/{$robot->id}/review", ['decision' => 'approve']));
        $this->assertNotNull($robot->fresh()->room_booking_id);
        $this->ok($this->actingAs($admin)->get('/admin/audit?verify=1'));
        $this->assertNull(\App\Models\AuditLog::firstBrokenId());
        $this->assertTrue(\App\Services\LedgerService::trialBalance()['balanced']);
    }
}
