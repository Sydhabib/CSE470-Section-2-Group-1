<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FacilityOpsController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\RoomBookingController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TransitController;
use App\Http\Controllers\TutorController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// F1: register with an institutional email, then verify the 6-digit code
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
});
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/verify', [AuthController::class, 'showVerify'])->name('verify.show');
    Route::post('/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify.post');
    Route::post('/verify/resend', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('verify.resend');
});

Route::middleware(['auth', 'active', 'campus.verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ---------- Module 1: verification and access (F1-F5) ----------
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/id', [AccountController::class, 'showId'])->name('id.show');
    Route::post('/account/id', [AccountController::class, 'submitId'])->name('id.submit');
    Route::get('/account/id/{user}/document', [AccountController::class, 'idDocument'])->name('id.document');
    Route::get('/trust', [AccountController::class, 'trust'])->name('trust.index');

    // ---------- Module 2: resource rental (F6-F15) ----------
    Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
    Route::post('/resources', [ResourceController::class, 'store'])->middleware('perm:resources.list')->name('resources.store');
    Route::get('/resources/stock', [ResourceController::class, 'stock'])->name('resources.stock');
    Route::get('/resources/calculator', [ResourceController::class, 'calculator'])->name('resources.calculator');
    Route::get('/resources/calendar', [ResourceController::class, 'calendar'])->name('resources.calendar');
    Route::get('/resources/{resource}', [ResourceController::class, 'show'])->name('resources.show');
    Route::patch('/resources/{resource}/toggle', [ResourceController::class, 'toggle'])->name('resources.toggle');
    Route::post('/resources/{resource}/rent', [RentalController::class, 'store'])->middleware('perm:rentals.request')->name('rentals.store');
    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/pre-rental', [RentalController::class, 'preRental'])->name('rentals.pre_rental');
    Route::get('/rentals/returns', [RentalController::class, 'returns'])->name('rentals.returns');
    Route::get('/rentals/hashes', [RentalController::class, 'hashes'])->name('rentals.hashes');
    Route::get('/rentals/pin-handover', [RentalController::class, 'pinHandover'])->name('rentals.pin');
    Route::get('/rentals/deposits', [DisputeController::class, 'deposits'])->name('rentals.deposits'); // <-- ADDED (F14)
    Route::get('/rentals/{rental}', [RentalController::class, 'show'])->name('rentals.show');
    Route::patch('/rentals/{rental}/decide', [RentalController::class, 'decide'])->name('rentals.decide');
    Route::patch('/rentals/{rental}/cancel', [RentalController::class, 'cancel'])->name('rentals.cancel');
    Route::post('/rentals/{rental}/inspect', [RentalController::class, 'inspect'])->name('rentals.inspect');
    Route::post('/rentals/{rental}/handover', [RentalController::class, 'handover'])->middleware('throttle:10,1')->name('rentals.handover');
    Route::post('/rentals/{rental}/dispute', [DisputeController::class, 'store'])->name('disputes.store');
    Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::post('/disputes/{dispute}/comment', [DisputeController::class, 'comment'])->name('disputes.comment');

    // ---------- Module 3: tutoring (F16-F20) ----------
    Route::get('/tutors', [TutorController::class, 'index'])->name('tutors.index');
    Route::get('/tutors/match', [TutorController::class, 'match'])->name('tutors.match'); // <-- ADDED
    Route::get('/tutors/me', [TutorController::class, 'me'])->middleware('perm:tutoring.offer')->name('tutors.me');
    Route::post('/tutors/me', [TutorController::class, 'saveProfile'])->middleware('perm:tutoring.offer')->name('tutors.save');
    Route::delete('/tutors/me', [TutorController::class, 'deleteProfile'])->name('tutors.delete');
    Route::post('/tutors/me/slots', [TutorController::class, 'addSlot'])->name('tutors.slots.add');
    Route::put('/tutors/slots/{slot}', [TutorController::class, 'updateSlot'])->name('tutors.slots.update');
    Route::delete('/tutors/slots/{slot}', [TutorController::class, 'removeSlot'])->name('tutors.slots.remove');
    Route::get('/tutors/{tutor}', [TutorController::class, 'show'])->name('tutors.show');
    Route::post('/tutors/{tutor}/book', [TutorController::class, 'book'])->middleware('perm:tutoring.book')->name('tutors.book');
    Route::get('/tutoring/sessions', [TutorController::class, 'sessions'])->name('tutoring.sessions');
    Route::get('/tutoring/ratings', [TutorController::class, 'ratings'])->name('tutoring.ratings'); // <-- ADDED
    Route::patch('/tutoring/sessions/{session}/{action}', [TutorController::class, 'change'])->whereIn('action', ['confirm', 'decline', 'complete', 'cancel'])->name('tutoring.change');
    Route::post('/tutoring/sessions/{session}/rating', [TutorController::class, 'rate'])->name('tutoring.rate');
    // ---------- Module 4: exams (F21-F31) ----------
    Route::middleware('perm:exams.manage')->group(function () {
        Route::get('/exams/questions', [ExamController::class, 'questions'])->name('questions.index');
        Route::post('/exams/questions', [ExamController::class, 'storeQuestion'])->name('questions.store');
        Route::delete('/exams/questions/{question}', [ExamController::class, 'destroyQuestion'])->name('questions.destroy');
        Route::get('/exams/builder', [ExamController::class, 'builder'])->name('exams.builder'); // <-- ADDED (F22)
        Route::post('/exams/build', [ExamController::class, 'build'])->name('exams.build');
    });
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/resume', [ExamController::class, 'resume'])->name('exams.resume'); // <-- ADDED (F24)
    Route::get('/exams/objective-grading', [ExamController::class, 'objectiveGrading'])->name('exams.objective'); // <-- ADDED (F25)
    Route::get('/exams/subjective-grading', [ExamController::class, 'subjectiveGrading'])->name('exams.subjective'); // <-- ADDED (F26)
    Route::get('/exams/{exam}/take', [ExamController::class, 'take'])->middleware('perm:exams.take')->name('exams.take');
    Route::post('/exams/attempts/{attempt}/autosave', [ExamController::class, 'autosave'])->name('exams.autosave');
    Route::post('/exams/attempts/{attempt}/signal', [ExamController::class, 'signal'])->name('exams.signal');
    Route::post('/exams/attempts/{attempt}/submit', [ExamController::class, 'submit'])->name('exams.submit');
    Route::get('/exams/attempts/{attempt}', [ExamController::class, 'result'])->name('exams.result');
    Route::post('/exams/attempts/{attempt}/regrade', [GradingController::class, 'requestRegrade'])->name('regrades.store');
    Route::get('/exams/regrades', [GradingController::class, 'regrades'])->name('regrades.index');
    Route::get('/exams/analytics', [GradingController::class, 'analytics'])->name('analytics.students');
    Route::middleware('perm:exams.grade')->group(function () {
        Route::get('/grading', [GradingController::class, 'index'])->name('grading.index');
        Route::get('/grading/integrity', [GradingController::class, 'integrityOverview'])->name('grading.integrity_log'); // <-- ADDED (F28)
        Route::post('/grading/attempts/{attempt}/override', [GradingController::class, 'override'])->name('grading.override');
        Route::get('/grading/attempts/{attempt}/integrity', [GradingController::class, 'integrity'])->name('grading.integrity');
        Route::get('/grading/similarity', [GradingController::class, 'similarity'])->name('grading.similarity');
        Route::patch('/exams/regrades/{regrade}', [GradingController::class, 'decideRegrade'])->name('regrades.decide');
    });
    // ---------- Module 5: facility logistics (F32-F40) ----------
    Route::get('/facilities/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/facilities/bookings', [RoomBookingController::class, 'index'])->name('bookings.index');
    Route::post('/facilities/bookings', [RoomBookingController::class, 'store'])->middleware('perm:rooms.book')->name('bookings.store');
    Route::patch('/facilities/bookings/{booking}/cancel', [RoomBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/facilities/timetable', [FacilityOpsController::class, 'timetable'])->name('timetable.index');
    Route::get('/facilities/seat-plans', [FacilityOpsController::class, 'seatPlans'])->name('seatplans.index');
    Route::middleware('perm:timetable.generate')->group(function () {
        Route::post('/facilities/sections', [FacilityOpsController::class, 'storeSection'])->name('sections.store');
        Route::delete('/facilities/sections/{section}', [FacilityOpsController::class, 'destroySection'])->name('sections.destroy');
        Route::post('/facilities/timetable', [FacilityOpsController::class, 'generate'])->name('timetable.generate');
        Route::post('/facilities/seat-plans', [FacilityOpsController::class, 'generateSeatPlan'])->name('seatplans.generate');
    });
    Route::get('/facilities/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attend/{token}', [AttendanceController::class, 'scan'])->name('attendance.scan');
    Route::get('/my-id', [AttendanceController::class, 'myId'])->name('attendance.myid');
    Route::middleware('perm:attendance.run')->group(function () {
        Route::post('/facilities/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/facilities/attendance/{session}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::get('/facilities/attendance/{session}/live', [AttendanceController::class, 'live'])->name('attendance.live');
        Route::post('/facilities/attendance/{session}/entrance', [AttendanceController::class, 'verifyEntrance'])->name('attendance.entrance');
    });
    Route::get('/facilities/consultations', [ConsultationController::class, 'index'])->name('consultations.index');
    Route::post('/facilities/consultations', [ConsultationController::class, 'storeSlot'])->middleware('perm:consultation.host')->name('consultations.store');
    Route::post('/facilities/consultations/{slot}/book', [ConsultationController::class, 'book'])->name('consultations.book');
    Route::patch('/facilities/consultations/bookings/{booking}', [ConsultationController::class, 'update'])->name('consultations.update');
    Route::get('/facilities/assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('/facilities/assets/overdue', [AssetController::class, 'overdue'])->name('assets.overdue');
    Route::middleware('perm:assets.issue')->group(function () {
        Route::post('/facilities/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::post('/facilities/assets/{asset}/issue', [AssetController::class, 'issue'])->name('assets.issue');
        Route::patch('/facilities/assets/loans/{loan}/receive', [AssetController::class, 'receive'])->name('assets.receive');
    });
    Route::get('/facilities/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/facilities/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::patch('/facilities/maintenance/{report}', [MaintenanceController::class, 'update'])->middleware('perm:maintenance.manage')->name('maintenance.update');

    // ---------- Module 6: transit (F41-F46) ----------
    Route::get('/transit', [TransitController::class, 'index'])->name('transit.index');
    Route::get('/transit/map', [TransitController::class, 'map'])->name('transit.map');
    Route::get('/transit/feed', [TransitController::class, 'feed'])->name('transit.feed');
    Route::get('/transit/occupancy', [TransitController::class, 'occupancy'])->name('transit.occupancy');
    Route::get('/transit/eta', [TransitController::class, 'eta'])->name('transit.eta');
    Route::get('/transit/alerts', [TransitController::class, 'alerts'])->name('transit.alerts');
    Route::middleware('perm:transit.drive')->group(function () {
        Route::get('/transit/driver', [TransitController::class, 'driver'])->name('transit.driver');
        Route::post('/transit/vehicles/{vehicle}/ping', [TransitController::class, 'ping'])->name('transit.ping');
        Route::post('/transit/vehicles/{vehicle}/board', [TransitController::class, 'board'])->name('transit.board');
    });
    Route::middleware('perm:transit.manage')->group(function () {
        Route::post('/transit/routes', [TransitController::class, 'storeRoute'])->name('transit.routes.store');
        Route::get('/transit/shifts', [TransitController::class, 'shifts'])->name('transit.shifts');
        Route::post('/transit/shifts', [TransitController::class, 'storeShift'])->name('transit.shifts.store');
        Route::patch('/transit/shifts/{shift}/cancel', [TransitController::class, 'cancelShift'])->name('transit.shifts.cancel');
        Route::post('/transit/alerts', [TransitController::class, 'storeAlert'])->name('transit.alerts.store');
        Route::patch('/transit/alerts/{alert}/resolve', [TransitController::class, 'resolveAlert'])->name('transit.alerts.resolve');
    });

    // ---------- Module 7: governance, messaging, reports (F47-F56) ----------
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{type}/{id}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{type}/{id}', [MessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');
    Route::get('/wallet', [LedgerController::class, 'wallet'])->name('wallet.index');
    Route::post('/wallet/transfer', [LedgerController::class, 'transfer'])->middleware('throttle:10,1')->name('wallet.transfer');
    Route::get('/escrow', [DisputeController::class, 'escrow'])->name('escrow.index');
    Route::get('/notices', [GovernanceController::class, 'notices'])->name('notices.index');
    Route::post('/notices', [GovernanceController::class, 'storeNotice'])->middleware('perm:notices.publish')->name('notices.store');
    Route::post('/notices/{notice}/read', [GovernanceController::class, 'readNotice'])->name('notices.read');
    Route::get('/safety', [GovernanceController::class, 'safety'])->name('safety.index');
    Route::post('/safety', [GovernanceController::class, 'storeSafety'])->middleware('throttle:10,1')->name('safety.store');
    Route::get('/clubs', [GovernanceController::class, 'clubs'])->name('clubs.index');
    Route::post('/clubs', [GovernanceController::class, 'storeClub'])->name('clubs.store');
    Route::patch('/clubs/{proposal}/review', [GovernanceController::class, 'reviewClub'])->name('clubs.review');
    Route::patch('/clubs/{proposal}/resubmit', [GovernanceController::class, 'resubmitClub'])->name('clubs.resubmit');
    Route::middleware('perm:reports.view')->group(function () {
        Route::get('/analytics', [ReportController::class, 'dashboard'])->name('analytics.dashboard');
        Route::get('/reports/semester', [ReportController::class, 'semester'])->name('reports.semester');
        Route::get('/reports/exporter', [ReportController::class, 'exporter'])->name('reports.exporter'); // <-- ADDED (F56)
    });

    // ---------- admin only ----------
    Route::middleware('role:admin')->group(function () {
        Route::post('/facilities/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::patch('/facilities/rooms/{room}/toggle', [RoomController::class, 'toggleStatus'])->name('rooms.toggle');
        Route::delete('/facilities/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::patch('/admin/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('admin.users.suspend');
        Route::patch('/admin/users/{user}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');
        Route::post('/admin/users/{user}/flag', [AdminUserController::class, 'flag'])->name('admin.users.flag');
        Route::patch('/admin/flags/{flag}', [AdminUserController::class, 'resolveFlag'])->name('admin.flags.resolve');
        Route::patch('/admin/users/{user}/role', [AccountController::class, 'changeRole'])->name('admin.users.role');
        Route::get('/admin/id-verification', [AccountController::class, 'idQueue'])->name('id.queue');
        Route::patch('/admin/id-verification/{user}', [AccountController::class, 'reviewId'])->name('id.review');
        Route::get('/admin/permissions', [AccountController::class, 'permissions'])->name('permissions.index');
        Route::put('/admin/permissions', [AccountController::class, 'savePermissions'])->name('permissions.save');
        Route::post('/admin/trust/recompute', [AccountController::class, 'recomputeTrust'])->name('trust.recompute');
        Route::post('/admin/rentals/{rental}/reset-pins', [RentalController::class, 'resetPins'])->name('rentals.resetPins');
        Route::get('/admin/arbitration', [DisputeController::class, 'arbitration'])->name('arbitration.index');
        Route::post('/admin/arbitration/{dispute}', [DisputeController::class, 'resolve'])->name('arbitration.resolve');
        Route::post('/wallet/grant', [LedgerController::class, 'grant'])->name('wallet.grant');
        Route::patch('/safety/{report}', [GovernanceController::class, 'handleSafety'])->name('safety.handle');
        Route::get('/admin/audit', [GovernanceController::class, 'audit'])->name('audit.index');
    });
});
