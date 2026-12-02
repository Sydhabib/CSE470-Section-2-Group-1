<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('student_id', 30)->nullable()->unique()->after('email');
            $table->string('role', 20)->default('student')->after('password');
            $table->boolean('is_suspended')->default(false)->after('role');
            $table->string('flag_reason', 255)->nullable()->after('is_suspended');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['student_id', 'role', 'is_suspended', 'flag_reason']);
        });
    }
};
