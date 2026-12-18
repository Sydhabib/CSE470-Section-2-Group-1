<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Rental;
use App\Models\Resource;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    // a real 8x8 PNG (UploadedFile::fake()->image needs GD, which this PC lacks)
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAgAAAAICAIAAABLbSncAAAAEklEQVR4nGP4z8CAFWEXHbQSACj/P8Fu7N9hAAAAAElFTkSuQmCC'));
    }

    private function u(string $name): User
    {
        return User::where('email', "{$name}@campussphere.edu")->first();
    }

    // F1
    public function test_registration_accepts_only_institutional_domains_and_needs_a_code(): void
    {
        $this->post('/register', ['name' => 'Test Person', 'email' => 'someone@gmail.com', 'department' => 'CSE', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->post('/register', ['name' => 'Test Person', 'email' => 'test.person@g.bracu.ac.bd', 'department' => 'CSE', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect('/verify');
        $u = User::where('email', 'test.person@g.bracu.ac.bd')->first();
        $this->assertSame('student', $u->role);
        $this->actingAs($u)->get('/dashboard')->assertRedirect('/verify');
        $this->actingAs($u)->post('/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($u)->post('/verify', ['code' => $u->fresh()->verification_code])->assertRedirect('/dashboard');
        $this->assertTrue($u->fresh()->is_verified);
        $this->assertSame(2000, LedgerService::wallet($u)->balance());
    }

    // F3
    public function test_rbac_matrix_blocks_and_allows(): void
    {
        $this->actingAs($this->u('habib'))->get('/exams/questions')->assertForbidden();
        $this->actingAs($this->u('faculty'))->get('/exams/questions')->assertOk();
        \App\Models\RolePermission::create(['role' => 'student', 'permission' => 'exams.manage']);
        $this->actingAs($this->u('habib'))->get('/exams/questions')->assertOk();
    }

    // F9-F14 full rental path with PINs, inspection photos and escrow
    public function test_rental_life_cycle_moves_tokens_through_escrow(): void
    {
        Storage::fake('public');
        $owner = $this->u('farzana');
        $borrower = $this->u('rafi');
        $res = Resource::where('owner_id', $owner->id)->first();
        $before = LedgerService::wallet($borrower)->balance();
        $this->actingAs($borrower)->post("/resources/{$res->id}/rent", ['start_date' => now()->addDays(10)->toDateString(), 'end_date' => now()->addDays(12)->toDateString()]);
        $rental = Rental::where('borrower_id', $borrower->id)->latest('id')->first();
        $this->assertSame('requested', $rental->status);
        $this->actingAs($owner)->patch("/rentals/{$rental->id}/decide", ['decision' => 'approve']);
        $rental->refresh();
        // handover before the pre-inspection is refused
        $this->actingAs($owner)->post("/rentals/{$rental->id}/handover", ['pin' => $rental->handover_pin])->assertSessionHasErrors('pin');
        $photo = $this->png('book.png');
        $checks = array_fill_keys(array_keys(config('campussphere.inspection_checklist')), 1);
        $this->actingAs($owner)->post("/rentals/{$rental->id}/inspect", ['stage' => 'pre', 'checks' => $checks, 'overall_condition' => 'good', 'photo' => $photo, 'client_ahash' => 'ffff0000ffff0000'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post("/rentals/{$rental->id}/handover", ['pin' => '99999'])->assertSessionHasErrors('pin');
        $this->actingAs($owner)->post("/rentals/{$rental->id}/handover", ["pin" => $rental->handover_pin])->assertSessionHasNoErrors();
        $rental->refresh();
        $this->assertSame('active', $rental->status);
        $hold = $rental->rental_fee + $rental->deposit_amount;
        $this->assertSame($before - $hold, LedgerService::wallet($borrower)->balance());
        $this->actingAs($owner)->post("/rentals/{$rental->id}/inspect", ['stage' => 'post', 'checks' => $checks, 'overall_condition' => 'good', 'photo' => $this->png('book2.png'), 'client_ahash' => 'ffff0000ffff0001']);
        $this->actingAs($borrower)->post("/rentals/{$rental->id}/handover", ['pin' => $rental->return_pin]);
        $rental->refresh();
        $this->assertSame('closed', $rental->status);
        $this->assertSame($before - $rental->rental_fee, LedgerService::wallet($borrower)->balance());
        $this->assertTrue(LedgerService::trialBalance()['balanced']);
    }

    // F50
    public function test_arbitration_splits_held_escrow(): void
    {
        $rental = Rental::where('status', 'disputed')->first();
        $hold = $rental->escrow;
        $owner = $rental->resource->owner;
        $ownerBefore = LedgerService::wallet($owner)->balance();
        $this->actingAs($this->u('admin'))->post("/admin/arbitration/{$rental->disputes->first()->id}", ['to_owner' => $rental->rental_fee + 300, 'note' => 'Screen damage confirmed by photos.']);
        $this->assertSame('closed', $rental->fresh()->status);
        $this->assertSame($ownerBefore + $rental->rental_fee + 300, LedgerService::wallet($owner)->balance());
        $this->assertSame(0, LedgerService::escrow()->balance());
    }

    // F23-F26 through HTTP
    public function test_exam_take_autosave_resume_submit(): void
    {
        $exam = Exam::first();
        $student = $this->u('rafi');
        \App\Models\RolePermission::firstOrCreate(['role' => 'student', 'permission' => 'exams.take']);
        $this->actingAs($student)->get("/exams/{$exam->id}/take")->assertOk();
        $attempt = $exam->attempts()->where('student_id', $student->id)->first();
        $qid = $exam->question_ids[0];
        $this->actingAs($student)->postJson("/exams/attempts/{$attempt->id}/autosave", ['answers' => [$qid => 'x']])->assertJson(['saved_count' => 1]);
        $this->actingAs($student)->postJson("/exams/attempts/{$attempt->id}/signal", ['type' => 'tab_hidden'])->assertJson(['tab_switches' => 1]);
        $this->actingAs($student)->get("/exams/{$exam->id}/take")->assertSee('reconnect #1');
        $this->actingAs($student)->post("/exams/attempts/{$attempt->id}/submit", ['answers' => []]);
        $this->assertSame('graded', $attempt->fresh()->status);
    }

    // F19/F20 Ornob's flow
    public function test_tutoring_flow_rules(): void
    {
        $tutor = \App\Models\TutorProfile::where('user_id', $this->u('ornob')->id)->first();
        $slot = $tutor->slots()->where('day', 'Tue')->first();
        $student = $this->u('rafi');
        $date = now()->next('Tue')->addWeek()->toDateString();
        $this->actingAs($student)->post("/tutors/{$tutor->id}/book", ['slot_id' => $slot->id, 'date' => now()->next('Wed')->toDateString()])->assertSessionHasErrors('date');
        $this->actingAs($student)->post("/tutors/{$tutor->id}/book", ['slot_id' => $slot->id, 'date' => $date]);
        $s = \App\Models\TutoringSession::where('student_id', $student->id)->where('status', 'pending')->first();
        $this->actingAs($student)->post("/tutoring/sessions/{$s->id}/rating", ['rating' => 5])->assertSessionHasErrors('rating');
        $this->actingAs($student)->patch("/tutoring/sessions/{$s->id}/confirm")->assertForbidden();
        $this->actingAs($this->u('ornob'))->patch("/tutoring/sessions/{$s->id}/confirm");
        $this->actingAs($this->u('ornob'))->patch("/tutoring/sessions/{$s->id}/complete");
        $this->actingAs($student)->post("/tutoring/sessions/{$s->id}/rating", ['rating' => 2]);
        $this->assertSame(4, $tutor->fresh()->rating_count);
        $this->assertEquals(3.8, (float) $tutor->fresh()->avg_rating); // (5+4+4+2)/4 = 3.75 -> 3.8
    }

    // F55
    public function test_audit_log_cannot_be_edited_and_chain_verifies(): void
    {
        $this->actingAs($this->u('admin'))->post('/admin/trust/recompute');
        $log = \App\Models\AuditLog::first();
        $this->assertNull(\App\Models\AuditLog::firstBrokenId());
        $this->expectException(\LogicException::class);
        $log->update(['action' => 'tampered']);
    }
}
