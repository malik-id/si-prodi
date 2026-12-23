<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // M1d.2 extension: append-only corrections; baseline fact is retained.
        Schema::create('student_status_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_semester_record_id')->constrained('student_semester_records');
            $table->foreignId('actor_user_id')->constrained('users');
            $table->foreignId('actor_assignment_id')->constrained('user_role_assignments');
            $table->string('previous_status', 32);
            $table->string('new_status', 32);
            $table->string('reason_code', 32);
            $table->dateTime('recorded_at', 6);
            $table->index(['student_semester_record_id', 'recorded_at', 'id'], 'ix_student_status_correction_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_status_corrections');
    }
};
