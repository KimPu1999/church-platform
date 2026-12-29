<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('education_departments')) Schema::create('education_departments', function (Blueprint $t) {
            $t->id(); $t->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $t->string('department_code'); $t->string('department_name'); $t->text('description')->nullable();
            $t->foreignId('leader_member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->unsignedSmallInteger('minimum_age')->nullable(); $t->unsignedSmallInteger('maximum_age')->nullable();
            $t->unsignedInteger('display_order')->default(0); $t->string('status')->default('active'); $t->timestamps();
            $t->unique(['church_id', 'department_code']);
        });
        if (!Schema::hasTable('education_classes')) Schema::create('education_classes', function (Blueprint $t) {
            $t->id(); $t->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $t->foreignId('church_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete();
            $t->foreignId('department_id')->constrained('education_departments')->restrictOnDelete();
            $t->string('class_code'); $t->string('class_name'); $t->text('description')->nullable();
            $t->string('classroom_reference')->nullable(); $t->unsignedInteger('maximum_capacity')->nullable();
            $t->date('start_date')->nullable(); $t->date('end_date')->nullable(); $t->string('status')->default('draft'); $t->timestamps();
            $t->unique(['church_id', 'class_code']);
        });
        if (!Schema::hasTable('education_students')) Schema::create('education_students', function (Blueprint $t) {
            $t->id(); $t->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->string('student_number')->unique(); $t->string('display_name'); $t->string('preferred_language')->default('en');
            $t->date('birth_date')->nullable(); $t->string('guardian_reference')->nullable(); $t->date('registration_date');
            $t->string('status')->default('pending'); $t->timestamps(); $t->index(['church_id', 'status']);
        });
        if (!Schema::hasTable('education_teachers')) Schema::create('education_teachers', function (Blueprint $t) {
            $t->id(); $t->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $t->foreignId('member_id')->constrained('members')->cascadeOnDelete(); $t->string('teacher_number')->unique();
            $t->text('teaching_skills')->nullable(); $t->json('availability')->nullable(); $t->string('training_status')->default('pending');
            $t->string('assignment_status')->default('active'); $t->date('start_date')->nullable(); $t->date('end_date')->nullable(); $t->timestamps();
            $t->unique(['church_id', 'member_id']);
        });
        if (!Schema::hasTable('education_courses')) Schema::create('education_courses', function (Blueprint $t) {
            $t->id(); $t->foreignId('church_id')->nullable()->constrained('churches')->nullOnDelete();
            $t->string('course_code'); $t->string('course_title'); $t->text('description')->nullable();
            $t->string('course_type')->default('sunday_school'); $t->string('language')->default('en');
            $t->foreignId('instructor_id')->nullable()->constrained('education_teachers')->nullOnDelete();
            $t->string('status')->default('draft'); $t->timestamps(); $t->unique(['church_id', 'course_code']);
        });
        if (!Schema::hasTable('education_enrollments')) Schema::create('education_enrollments', function (Blueprint $t) {
            $t->id(); $t->string('enrollment_number')->unique(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete();
            $t->foreignId('class_id')->nullable()->constrained('education_classes')->nullOnDelete(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->nullOnDelete();
            $t->foreignId('church_year_id')->nullable()->constrained('fellowship_years')->nullOnDelete(); $t->date('enrollment_date');
            $t->string('approval_status')->default('pending_approval'); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('completed_at')->nullable(); $t->text('withdrawal_reason')->nullable(); $t->timestamps();
            $t->index(['student_id', 'class_id', 'approval_status']);
        });
        if (!Schema::hasTable('education_sessions')) Schema::create('education_sessions', function (Blueprint $t) {
            $t->id(); $t->string('session_number')->unique(); $t->foreignId('class_id')->constrained('education_classes')->cascadeOnDelete();
            $t->foreignId('teacher_id')->nullable()->constrained('education_teachers')->nullOnDelete(); $t->date('session_date');
            $t->time('start_at')->nullable(); $t->time('end_at')->nullable(); $t->string('lesson_title')->nullable();
            $t->string('status')->default('planned'); $t->text('completion_summary')->nullable(); $t->timestamps();
            $t->index(['class_id', 'session_date', 'status']);
        });
        if (!Schema::hasTable('education_attendance')) Schema::create('education_attendance', function (Blueprint $t) {
            $t->id(); $t->foreignId('session_id')->constrained('education_sessions')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->string('status')->default('not_recorded');
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps();
            $t->unique(['session_id', 'student_id']);
        });
        if (DB::table('education_departments')->count() === 0) {
            foreach ([['NURSERY', 'Nursery'], ['PRIMARY', 'Primary'], ['JUNIOR', 'Junior'], ['YOUTH', 'Youth'], ['ADULT_BIBLE', 'Adult Bible Study']] as $index => [$code, $name]) {
                DB::table('education_departments')->insert(['department_code' => $code, 'department_name' => $name, 'display_order' => $index, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (['education_attendance', 'education_sessions', 'education_enrollments', 'education_courses', 'education_teachers', 'education_students', 'education_classes', 'education_departments'] as $table) Schema::dropIfExists($table);
    }
};
