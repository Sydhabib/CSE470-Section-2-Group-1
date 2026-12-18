<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'equipment_summary')) {
                $table->string('equipment_summary', 255)->nullable()->after('capacity');
            }
        });

        Schema::table('room_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('room_bookings', 'attendee_count')) {
                $table->unsignedInteger('attendee_count')->default(1)->after('course_or_event');
            }
            if (!Schema::hasColumn('room_bookings', 'notes')) {
                $table->string('notes', 255)->nullable()->after('status');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'violation_count')) {
                $table->unsignedInteger('violation_count')->default(0)->after('flag_reason');
            }
            if (!Schema::hasColumn('users', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('violation_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (Schema::hasColumn('rooms', 'equipment_summary')) {
                $table->dropColumn('equipment_summary');
            }
        });

        Schema::table('room_bookings', function (Blueprint $table) {
            $cols = array_filter(['attendee_count', 'notes'], fn($c) => Schema::hasColumn('room_bookings', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['violation_count', 'suspended_at'], fn($c) => Schema::hasColumn('users', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
