<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tables for features 1-56 that Sprint 1-4 did not have yet.
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Module 1: verification and access (F1-F5) ----------
        Schema::table('users', function (Blueprint $table) {
            $table->string('department', 60)->nullable()->after('student_id');
            $table->boolean('is_verified')->default(false)->after('role');
            $table->string('verification_code', 10)->nullable();
            $table->timestamp('verification_expires_at')->nullable();
            $table->string('id_status', 20)->default('none'); // none, pending, approved, rejected
            $table->string('id_document_path')->nullable();
            $table->string('id_document_hash', 64)->nullable();
            $table->string('id_review_note')->nullable();
            $table->foreignId('id_reviewed_by')->nullable();
            $table->decimal('trust_score', 5, 1)->default(50);
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);
            $table->string('permission', 60);
            $table->unique(['role', 'permission']);
            $table->timestamps();
        });

        Schema::create('user_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flagged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason');
            $table->string('severity', 10)->default('low'); // low, medium, high
            $table->string('source', 30)->default('manual'); // manual, safety_report, dispute, system
            $table->string('status', 20)->default('open'); // open, actioned, dismissed
            $table->timestamps();
        });

        Schema::create('trust_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60);
            $table->decimal('delta', 5, 1);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // ---------- Module 2: peer resource rental (F6-F15) ----------
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('category', 30);
            $table->string('course_code', 20)->nullable();
            $table->text('description')->nullable();
            $table->string('condition', 20)->default('good');
            $table->unsignedInteger('item_value')->default(0);
            $table->unsignedInteger('daily_fee')->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('photo_path')->nullable();
            $table->boolean('is_listed')->default(true);
            $table->timestamps();
        });

        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('days');
            $table->unsignedInteger('rental_fee');
            $table->unsignedInteger('deposit_amount');
            $table->string('status', 20)->default('requested');
            $table->string('handover_pin', 4)->nullable();
            $table->string('return_pin', 4)->nullable();
            $table->unsignedTinyInteger('pin_attempts')->default(0);
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rental_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspector_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 10); // pre, post
            $table->json('checklist');
            $table->string('overall_condition', 20);
            $table->string('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('sha256', 64)->nullable();
            $table->string('phash', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('rental_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason');
            $table->unsignedInteger('claimed_amount')->default(0);
            $table->string('status', 20)->default('open'); // open, under_review, resolved
            $table->unsignedInteger('awarded_to_owner')->nullable();
            $table->unsignedInteger('refunded_to_borrower')->nullable();
            $table->string('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dispute_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // ---------- Module 3: peer tutoring (F16-F20) ----------
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('subjects');
            $table->string('course_codes')->nullable();
            $table->text('bio')->nullable();
            $table->unsignedInteger('session_fee')->default(0);
            $table->decimal('avg_rating', 3, 1)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
        });

        Schema::create('tutor_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_profile_id')->constrained()->cascadeOnDelete();
            $table->string('day', 3);
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->timestamps();
        });

        Schema::create('tutoring_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tutor_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->string('topic', 150)->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('feedback')->nullable();
            $table->timestamps();
        });

        // ---------- Module 4: exams (F21-F31) ----------
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->string('course_code', 20)->index();
            $table->string('topic', 120);
            $table->string('learning_outcome', 20);
            $table->string('difficulty', 10);
            $table->string('question_type', 20); // mcq, multi_select, short_answer, essay, code
            $table->text('prompt');
            $table->json('options')->nullable();
            $table->json('correct_answer')->nullable();
            $table->json('rubric_keywords')->nullable();
            $table->decimal('max_points', 5, 1)->default(10);
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('course_code', 20)->index();
            $table->unsignedInteger('duration_minutes')->default(45);
            $table->json('rules');
            $table->json('question_ids');
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->json('question_order');
            $table->json('answers')->nullable();
            $table->json('breakdown')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('last_saved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('reconnect_count')->default(0);
            $table->unsignedInteger('tab_switches')->default(0);
            $table->string('status', 20)->default('in_progress'); // in_progress, graded
            $table->decimal('objective_score', 6, 2)->default(0);
            $table->decimal('subjective_score', 6, 2)->default(0);
            $table->decimal('override_delta', 6, 2)->default(0);
            $table->string('override_reason')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('final_score', 6, 2)->default(0);
            $table->decimal('max_score', 6, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('exam_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // tab_hidden, window_blur, copy, paste, resume
            $table->string('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('regrade_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('question_id')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending, accepted, rejected
            $table->decimal('score_change', 6, 2)->default(0);
            $table->string('response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---------- Module 5: facility logistics (F34-F40) ----------
        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->string('course_code', 20);
            $table->string('section', 5);
            $table->string('title', 120);
            $table->string('faculty_name', 100);
            $table->foreignId('faculty_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('enrolled');
            $table->unsignedTinyInteger('sessions_per_week')->default(2);
            $table->boolean('needs_lab')->default(false);
            $table->unique(['course_code', 'section']);
            $table->timestamps();
        });

        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10); // class, exam
            $table->foreignId('course_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('day', 10)->nullable();
            $table->date('exam_date')->nullable();
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->timestamps();
        });

        Schema::create('seat_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->date('exam_date');
            $table->string('start_time', 5);
            $table->json('layout');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('kind', 20)->default('class'); // class, entrance
            $table->foreignId('course_section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('token', 40)->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('method', 10)->default('qr');
            $table->timestamps();
            $table->unique(['attendance_session_id', 'user_id']);
        });

        Schema::create('consultation_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $table->date('slot_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('location', 100);
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->timestamps();
        });

        Schema::create('consultation_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('purpose', 200);
            $table->string('status', 20)->default('booked'); // booked, cancelled, attended, no_show
            $table->string('faculty_note')->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 30)->unique();
            $table->string('name', 120);
            $table->string('category', 30);
            $table->string('status', 20)->default('available'); // available, on_loan, maintenance, retired
            $table->unsignedInteger('daily_late_fee')->default(20);
            $table->unsignedInteger('replacement_value')->default(0);
            $table->timestamps();
        });

        Schema::create('asset_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('due_at');
            $table->dateTime('returned_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->unsignedInteger('late_fee')->default(0);
            $table->boolean('fee_charged')->default(false);
            $table->timestamps();
        });

        Schema::create('maintenance_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location_text', 150)->nullable();
            $table->string('category', 30);
            $table->string('severity', 10);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('open'); // open, assigned, in_progress, resolved
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // ---------- Module 6: transit (F41-F46) ----------
        Schema::create('shuttle_routes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 120);
            $table->string('color', 7)->default('#1d4ed8');
            $table->unsignedInteger('avg_speed_kmh')->default(22);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shuttle_route_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('seq');
            $table->string('name', 100);
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->unsignedInteger('minutes_from_start');
            $table->timestamps();
        });

        Schema::create('route_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shuttle_route_id')->constrained()->cascadeOnDelete();
            $table->string('departure_time', 5);
            $table->string('days', 40)->default('Sun,Mon,Tue,Wed,Thu');
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate', 30)->unique();
            $table->unsignedInteger('capacity');
            $table->string('status', 20)->default('in_service'); // in_service, idle, maintenance
            $table->foreignId('shuttle_route_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->decimal('speed_kmh', 5, 1)->nullable();
            $table->timestamp('last_ping_at')->nullable();
            $table->unsignedInteger('occupancy')->default(0);
            $table->timestamps();
        });

        Schema::create('occupancy_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('stop_name', 100)->nullable();
            $table->unsignedInteger('boarded')->default(0);
            $table->unsignedInteger('alighted')->default(0);
            $table->unsignedInteger('occupancy_after');
            $table->timestamps();
        });

        Schema::create('driver_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shuttle_route_id')->nullable()->constrained()->nullOnDelete();
            $table->date('shift_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->string('status', 20)->default('scheduled');
            $table->timestamps();
        });

        Schema::create('transit_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shuttle_route_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // delay, emergency, info
            $table->string('message');
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // ---------- Module 7: governance, ledger, reports (F47-F56) ----------
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('thread_type', 30); // rental, tutoring, room_booking, consultation, asset_loan
            $table->unsignedBigInteger('thread_id');
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['thread_type', 'thread_id']);
        });

        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('type', 20); // wallet, escrow, revenue, treasury
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('ref_type', 30)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('memo', 200);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('debit')->default(0);
            $table->unsignedInteger('credit')->default(0);
            $table->timestamps();
        });

        Schema::create('escrow_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('payer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('purpose', 30)->default('deposit');
            $table->string('status', 20)->default('held'); // held, released, forfeited, split
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('body');
            $table->string('audience_role', 20)->nullable();
            $table->string('audience_department', 60)->nullable();
            $table->string('priority', 10)->default('normal'); // normal, important, urgent
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notice_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['notice_id', 'user_id']);
        });

        Schema::create('safety_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 30);
            $table->string('location', 120)->nullable();
            $table->text('description');
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 20)->default('open'); // open, investigating, upheld, dismissed
            $table->string('admin_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('club_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposer_id')->constrained('users')->cascadeOnDelete();
            $table->string('club_name', 100);
            $table->string('event_title', 150);
            $table->text('description');
            $table->date('event_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('expected_attendees');
            $table->unsignedInteger('budget')->default(0);
            $table->string('status', 30)->default('submitted'); // submitted, advisor_approved, approved, rejected, revision
            $table->foreignId('room_booking_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('proposal_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('club_proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 20); // advisor, admin
            $table->string('decision', 20); // approve, reject, revision
            $table->string('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('prev_hash', 64);
            $table->string('hash', 64);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'proposal_reviews', 'club_proposals', 'safety_reports', 'notice_reads', 'notices',
            'escrow_holds', 'ledger_entries', 'ledger_transactions', 'ledger_accounts', 'messages',
            'transit_alerts', 'driver_shifts', 'occupancy_logs', 'vehicles', 'route_departures', 'route_stops', 'shuttle_routes',
            'maintenance_reports', 'asset_loans', 'assets', 'consultation_bookings', 'consultation_slots',
            'attendance_records', 'attendance_sessions', 'seat_plans', 'timetable_entries', 'course_sections',
            'regrade_requests', 'exam_events', 'exam_attempts', 'exams', 'questions',
            'tutoring_sessions', 'tutor_slots', 'tutor_profiles',
            'dispute_events', 'rental_disputes', 'rental_inspections', 'rentals', 'resources',
            'trust_events', 'user_flags', 'role_permissions',
        ] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['department', 'is_verified', 'verification_code', 'verification_expires_at', 'id_status',
                'id_document_path', 'id_document_hash', 'id_review_note', 'id_reviewed_by', 'trust_score']);
        });
    }
};
