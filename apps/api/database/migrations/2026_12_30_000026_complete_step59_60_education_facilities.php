<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('education_courses')) Schema::table('education_courses', function (Blueprint $t) {
            if (!Schema::hasColumn('education_courses', 'slug')) $t->string('slug')->nullable()->unique();
            if (!Schema::hasColumn('education_courses', 'category')) $t->string('category')->nullable();
            if (!Schema::hasColumn('education_courses', 'cover_url')) $t->string('cover_url')->nullable();
            if (!Schema::hasColumn('education_courses', 'difficulty')) $t->string('difficulty')->nullable();
            if (!Schema::hasColumn('education_courses', 'learning_objectives')) $t->text('learning_objectives')->nullable();
            if (!Schema::hasColumn('education_courses', 'prerequisites')) $t->text('prerequisites')->nullable();
            if (!Schema::hasColumn('education_courses', 'estimated_duration_minutes')) $t->unsignedInteger('estimated_duration_minutes')->nullable();
            if (!Schema::hasColumn('education_courses', 'capacity')) $t->unsignedInteger('capacity')->nullable();
            if (!Schema::hasColumn('education_courses', 'enrollment_start')) $t->date('enrollment_start')->nullable();
            if (!Schema::hasColumn('education_courses', 'enrollment_end')) $t->date('enrollment_end')->nullable();
            if (!Schema::hasColumn('education_courses', 'certificate_eligible')) $t->boolean('certificate_eligible')->default(false);
            if (!Schema::hasColumn('education_courses', 'public_visible')) $t->boolean('public_visible')->default(false);
            if (!Schema::hasColumn('education_courses', 'approval_status')) $t->string('approval_status')->default('not_submitted');
            if (!Schema::hasColumn('education_courses', 'published_at')) $t->timestamp('published_at')->nullable();
        });
        if (Schema::hasTable('education_classes')) Schema::table('education_classes', function (Blueprint $t) {
            if (!Schema::hasColumn('education_classes', 'age_group')) $t->string('age_group')->nullable();
            if (!Schema::hasColumn('education_classes', 'teacher_id')) $t->foreignId('teacher_id')->nullable()->constrained('education_teachers')->nullOnDelete();
            if (!Schema::hasColumn('education_classes', 'assistant_teacher_id')) $t->foreignId('assistant_teacher_id')->nullable()->constrained('education_teachers')->nullOnDelete();
            if (!Schema::hasColumn('education_classes', 'meeting_schedule')) $t->json('meeting_schedule')->nullable();
            if (!Schema::hasColumn('education_classes', 'ministry_name')) $t->string('ministry_name')->nullable();
        });
        if (Schema::hasTable('education_teachers')) Schema::table('education_teachers', function (Blueprint $t) {
            if (!Schema::hasColumn('education_teachers', 'approval_status')) $t->string('approval_status')->default('pending');
            if (!Schema::hasColumn('education_teachers', 'safeguarding_status')) $t->string('safeguarding_status')->default('not_reviewed');
            if (!Schema::hasColumn('education_teachers', 'languages')) $t->json('languages')->nullable();
        });
        if (Schema::hasTable('education_students')) Schema::table('education_students', function (Blueprint $t) {
            if (!Schema::hasColumn('education_students', 'contact_preferences')) $t->json('contact_preferences')->nullable();
            if (!Schema::hasColumn('education_students', 'guardian_user_id')) $t->foreignId('guardian_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        if (Schema::hasTable('education_sessions')) Schema::table('education_sessions', function (Blueprint $t) {
            if (!Schema::hasColumn('education_sessions', 'timezone')) $t->string('timezone')->default('Asia/Yangon');
            if (!Schema::hasColumn('education_sessions', 'recurrence_rule')) $t->string('recurrence_rule')->nullable();
            if (!Schema::hasColumn('education_sessions', 'location')) $t->string('location')->nullable();
        });
        if (!Schema::hasTable('education_course_modules')) Schema::create('education_course_modules', function (Blueprint $t) {
            $t->id(); $t->foreignId('course_id')->constrained('education_courses')->cascadeOnDelete(); $t->string('title'); $t->string('title_my')->nullable(); $t->text('description')->nullable(); $t->text('learning_objectives')->nullable(); $t->unsignedInteger('display_order')->default(0); $t->string('status')->default('draft'); $t->timestamp('release_at')->nullable(); $t->timestamps(); $t->index(['course_id', 'display_order']);
        });
        if (!Schema::hasTable('education_lessons')) Schema::create('education_lessons', function (Blueprint $t) {
            $t->id(); $t->foreignId('module_id')->constrained('education_course_modules')->cascadeOnDelete(); $t->string('title'); $t->string('title_my')->nullable(); $t->text('description')->nullable(); $t->text('lesson_content')->nullable(); $t->text('teacher_notes')->nullable(); $t->text('student_materials')->nullable(); $t->text('discussion_questions')->nullable(); $t->unsignedInteger('estimated_duration_minutes')->nullable(); $t->timestamp('release_at')->nullable(); $t->string('status')->default('draft'); $t->unsignedInteger('display_order')->default(0); $t->timestamps(); $t->index(['module_id', 'display_order']);
        });
        if (!Schema::hasTable('education_scripture_references')) Schema::create('education_scripture_references', function (Blueprint $t) {
            $t->id(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->cascadeOnDelete(); $t->foreignId('lesson_id')->nullable()->constrained('education_lessons')->cascadeOnDelete(); $t->unsignedBigInteger('study_group_id')->nullable(); $t->string('book'); $t->unsignedSmallInteger('chapter'); $t->unsignedSmallInteger('start_verse'); $t->unsignedSmallInteger('end_verse')->nullable(); $t->string('translation')->nullable(); $t->string('label')->nullable(); $t->timestamps(); $t->index(['book', 'chapter']);
        });
        if (!Schema::hasTable('education_study_groups')) Schema::create('education_study_groups', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('group_type')->default('bible_study'); $t->foreignId('leader_user_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('assistant_user_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('location')->nullable(); $t->json('meeting_schedule')->nullable(); $t->text('study_topic')->nullable(); $t->text('private_notes_ciphertext')->nullable(); $t->unsignedInteger('capacity')->nullable(); $t->string('visibility')->default('private'); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('education_group_members')) Schema::create('education_group_members', function (Blueprint $t) {
            $t->id(); $t->foreignId('group_id')->constrained('education_study_groups')->cascadeOnDelete(); $t->foreignId('student_id')->nullable()->constrained('education_students')->nullOnDelete(); $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); $t->string('status')->default('active'); $t->timestamp('joined_at')->nullable(); $t->timestamps(); $t->unique(['group_id', 'student_id', 'member_id']);
        });
        if (!Schema::hasTable('education_assignments')) Schema::create('education_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->cascadeOnDelete(); $t->foreignId('lesson_id')->nullable()->constrained('education_lessons')->cascadeOnDelete(); $t->string('title'); $t->text('instructions')->nullable(); $t->date('due_on')->nullable(); $t->decimal('maximum_score', 8, 2)->nullable(); $t->string('submission_format')->default('text'); $t->text('rubric')->nullable(); $t->string('status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('education_submissions')) Schema::create('education_submissions', function (Blueprint $t) {
            $t->id(); $t->foreignId('assignment_id')->constrained('education_assignments')->cascadeOnDelete(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->text('submission_text')->nullable(); $t->string('file_path')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->string('status')->default('draft'); $t->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete(); $t->decimal('score', 8, 2)->nullable(); $t->text('feedback')->nullable(); $t->timestamps(); $t->unique(['assignment_id', 'student_id']);
        });
        if (!Schema::hasTable('education_assessments')) Schema::create('education_assessments', function (Blueprint $t) {
            $t->id(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->cascadeOnDelete(); $t->foreignId('lesson_id')->nullable()->constrained('education_lessons')->cascadeOnDelete(); $t->string('title'); $t->text('instructions')->nullable(); $t->unsignedSmallInteger('time_limit_minutes')->nullable(); $t->unsignedSmallInteger('attempt_limit')->default(1); $t->boolean('randomize_questions')->default(false); $t->string('status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('education_questions')) Schema::create('education_questions', function (Blueprint $t) {
            $t->id(); $t->foreignId('assessment_id')->constrained('education_assessments')->cascadeOnDelete(); $t->string('question_type'); $t->text('question_text'); $t->json('options')->nullable(); $t->text('answer_key_ciphertext')->nullable(); $t->decimal('points', 8, 2)->default(1); $t->unsignedInteger('display_order')->default(0); $t->timestamps();
        });
        if (!Schema::hasTable('education_assessment_attempts')) Schema::create('education_assessment_attempts', function (Blueprint $t) {
            $t->id(); $t->foreignId('assessment_id')->constrained('education_assessments')->cascadeOnDelete(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->timestamp('started_at')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->string('status')->default('in_progress'); $t->decimal('score', 8, 2)->nullable(); $t->timestamps(); $t->index(['assessment_id', 'student_id']);
        });
        if (!Schema::hasTable('education_grades')) Schema::create('education_grades', function (Blueprint $t) {
            $t->id(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->cascadeOnDelete(); $t->foreignId('assignment_id')->nullable()->constrained('education_assignments')->cascadeOnDelete(); $t->foreignId('assessment_id')->nullable()->constrained('education_assessments')->cascadeOnDelete(); $t->decimal('score', 8, 2); $t->decimal('maximum_score', 8, 2)->nullable(); $t->text('feedback')->nullable(); $t->boolean('published')->default(false); $t->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('education_programs')) Schema::create('education_programs', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('program_type'); $t->text('description')->nullable(); $t->json('stages')->nullable(); $t->string('status')->default('draft'); $t->boolean('public_visible')->default(false); $t->timestamps();
        });
        if (!Schema::hasTable('education_mentor_assignments')) Schema::create('education_mentor_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('program_id')->constrained('education_programs')->cascadeOnDelete(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->foreignId('mentor_user_id')->constrained('users')->cascadeOnDelete(); $t->boolean('consent_recorded')->default(false); $t->string('status')->default('pending'); $t->text('private_reflections_ciphertext')->nullable(); $t->timestamps(); $t->unique(['program_id', 'student_id']);
        });
        if (!Schema::hasTable('education_learning_progress')) Schema::create('education_learning_progress', function (Blueprint $t) {
            $t->id(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->cascadeOnDelete(); $t->foreignId('program_id')->nullable()->constrained('education_programs')->cascadeOnDelete(); $t->unsignedInteger('completed_units')->default(0); $t->unsignedInteger('total_units')->default(0); $t->string('status')->default('in_progress'); $t->timestamp('last_activity_at')->nullable(); $t->timestamps(); $t->index(['student_id', 'status']);
        });
        if (!Schema::hasTable('education_certificates')) Schema::create('education_certificates', function (Blueprint $t) {
            $t->id(); $t->string('certificate_number')->unique(); $t->foreignId('student_id')->constrained('education_students')->cascadeOnDelete(); $t->foreignId('course_id')->nullable()->constrained('education_courses')->nullOnDelete(); $t->foreignId('program_id')->nullable()->constrained('education_programs')->nullOnDelete(); $t->date('completion_date')->nullable(); $t->foreignId('authorized_signatory_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('verification_token')->unique(); $t->string('status')->default('pending_review'); $t->timestamp('issued_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('education_resources')) Schema::create('education_resources', function (Blueprint $t) {
            $t->id(); $t->string('title'); $t->text('description')->nullable(); $t->string('resource_type'); $t->string('language')->default('en'); $t->string('file_path')->nullable(); $t->string('external_url')->nullable(); $t->string('license_information')->nullable(); $t->string('access_scope')->default('enrolled'); $t->string('review_status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['resource_type', 'review_status']);
        });
        if (!Schema::hasTable('education_approval_requests')) Schema::create('education_approval_requests', function (Blueprint $t) {
            $t->id(); $t->string('resource_type'); $t->unsignedBigInteger('resource_id'); $t->string('approval_type'); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('pending'); $t->text('comments')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id', 'status']);
        });
        if (!Schema::hasTable('education_audit_logs')) Schema::create('education_audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']);
        });

        if (Schema::hasTable('facilities')) Schema::table('facilities', function (Blueprint $t) {
            if (!Schema::hasColumn('facilities', 'accessibility_information')) $t->text('accessibility_information')->nullable();
            if (!Schema::hasColumn('facilities', 'booking_rules')) $t->text('booking_rules')->nullable();
            if (!Schema::hasColumn('facilities', 'setup_buffer_minutes')) $t->unsignedSmallInteger('setup_buffer_minutes')->default(0);
            if (!Schema::hasColumn('facilities', 'cleanup_buffer_minutes')) $t->unsignedSmallInteger('cleanup_buffer_minutes')->default(0);
            if (!Schema::hasColumn('facilities', 'responsible_department')) $t->string('responsible_department')->nullable();
            if (!Schema::hasColumn('facilities', 'public_visible')) $t->boolean('public_visible')->default(false);
        });
        if (!Schema::hasTable('facility_venue_images')) Schema::create('facility_venue_images', function (Blueprint $t) { $t->id(); $t->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete(); $t->string('file_path'); $t->string('alt_text')->nullable(); $t->boolean('public_visible')->default(false); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); });
        if (!Schema::hasTable('facility_availability_rules')) Schema::create('facility_availability_rules', function (Blueprint $t) { $t->id(); $t->foreignId('facility_id')->constrained('facilities')->cascadeOnDelete(); $t->unsignedSmallInteger('day_of_week'); $t->time('starts_at'); $t->time('ends_at'); $t->string('status')->default('available'); $t->date('effective_from')->nullable(); $t->date('effective_until')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('facility_booking_requests')) Schema::create('facility_booking_requests', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('facility_id')->constrained('facilities')->restrictOnDelete(); $t->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('event_title'); $t->string('event_category')->nullable(); $t->string('ministry_name')->nullable(); $t->timestamp('starts_at'); $t->timestamp('ends_at'); $t->string('timezone')->default('Asia/Yangon'); $t->unsignedInteger('expected_attendance')->nullable(); $t->text('setup_requirements')->nullable(); $t->text('cleanup_requirements')->nullable(); $t->text('accessibility_needs')->nullable(); $t->string('contact_details')->nullable(); $t->string('approval_status')->default('not_submitted'); $t->string('status')->default('draft'); $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['facility_id', 'starts_at', 'ends_at', 'status']);
        });
        if (!Schema::hasTable('facility_booking_occurrences')) Schema::create('facility_booking_occurrences', function (Blueprint $t) { $t->id(); $t->foreignId('booking_id')->constrained('facility_booking_requests')->cascadeOnDelete(); $t->timestamp('starts_at'); $t->timestamp('ends_at'); $t->string('status')->default('scheduled'); $t->text('override_reason')->nullable(); $t->timestamps(); $t->unique(['booking_id', 'starts_at']); });
        if (!Schema::hasTable('facility_booking_approvals')) Schema::create('facility_booking_approvals', function (Blueprint $t) { $t->id(); $t->foreignId('booking_id')->constrained('facility_booking_requests')->cascadeOnDelete(); $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('decision')->default('pending'); $t->text('comments')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('facility_booking_resources')) Schema::create('facility_booking_resources', function (Blueprint $t) { $t->id(); $t->foreignId('booking_id')->constrained('facility_booking_requests')->cascadeOnDelete(); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->unsignedInteger('quantity')->default(1); $t->string('status')->default('requested'); $t->timestamps(); $t->index(['resource_type', 'resource_id']); });
        if (!Schema::hasTable('facility_equipment_reservations')) Schema::create('facility_equipment_reservations', function (Blueprint $t) { $t->id(); $t->string('reference')->unique(); $t->foreignId('booking_id')->nullable()->constrained('facility_booking_requests')->nullOnDelete(); $t->foreignId('asset_id')->constrained('church_assets')->restrictOnDelete(); $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete(); $t->unsignedInteger('requested_quantity')->default(1); $t->timestamp('pickup_at'); $t->timestamp('return_at'); $t->string('status')->default('requested'); $t->timestamps(); $t->index(['asset_id', 'pickup_at', 'return_at', 'status']); });
        if (!Schema::hasTable('facility_equipment_return_records')) Schema::create('facility_equipment_return_records', function (Blueprint $t) { $t->id(); $t->foreignId('reservation_id')->constrained('facility_equipment_reservations')->cascadeOnDelete(); $t->unsignedInteger('returned_quantity')->default(0); $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('returned_at')->nullable(); $t->string('condition_on_return')->nullable(); $t->text('damage_report')->nullable(); $t->text('missing_items')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('facility_event_logistics')) Schema::create('facility_event_logistics', function (Blueprint $t) { $t->id(); $t->foreignId('booking_id')->constrained('facility_booking_requests')->cascadeOnDelete(); $t->string('status')->default('planning'); $t->text('seating_arrangements')->nullable(); $t->text('accessibility_arrangements')->nullable(); $t->text('refreshment_arrangements')->nullable(); $t->text('blockers')->nullable(); $t->timestamps(); });
        if (!Schema::hasTable('facility_tasks')) Schema::create('facility_tasks', function (Blueprint $t) { $t->id(); $t->string('reference')->unique(); $t->foreignId('booking_id')->nullable()->constrained('facility_booking_requests')->nullOnDelete(); $t->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete(); $t->string('task_type'); $t->string('title'); $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('scheduled_start')->nullable(); $t->timestamp('due_at')->nullable(); $t->string('priority')->default('normal'); $t->text('checklist')->nullable(); $t->string('status')->default('pending'); $t->text('completion_notes')->nullable(); $t->timestamps(); $t->index(['assigned_to', 'status', 'due_at']); });
        if (!Schema::hasTable('facility_task_assignments')) Schema::create('facility_task_assignments', function (Blueprint $t) { $t->id(); $t->foreignId('task_id')->constrained('facility_tasks')->cascadeOnDelete(); $t->foreignId('assigned_to')->constrained('users')->cascadeOnDelete(); $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['task_id', 'assigned_to']); });
        if (!Schema::hasTable('facility_audit_events')) Schema::create('facility_audit_events', function (Blueprint $t) { $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type', 'resource_id']); });

        $education = ['education.dashboard.view','education.courses.manage','education.courses.publish','education.classes.manage','education.teachers.manage','education.enrollments.manage','education.attendance.record','education.assessments.manage','education.grades.publish','education.certificates.issue','education.resources.manage','education.reports.view'];
        $facilities = ['facilities.dashboard.view','facilities.venues.manage','facilities.bookings.request','facilities.bookings.manage','facilities.bookings.approve','facilities.equipment.view','facilities.equipment.reserve','facilities.equipment.checkout','facilities.equipment.return','facilities.tasks.manage','facilities.maintenance.manage','facilities.reports.view'];
        foreach (array_merge($education, $facilities) as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin','church_admin','church_secretary','pastor','education_coordinator','teacher','facility_coordinator','facility_staff'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', array_merge($education, $facilities))->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        foreach (['facility_audit_events','facility_task_assignments','facility_tasks','facility_event_logistics','facility_equipment_return_records','facility_equipment_reservations','facility_booking_resources','facility_booking_approvals','facility_booking_occurrences','facility_booking_requests','facility_availability_rules','facility_venue_images','education_audit_logs','education_approval_requests','education_resources','education_certificates','education_learning_progress','education_mentor_assignments','education_programs','education_grades','education_assessment_attempts','education_questions','education_assessments','education_submissions','education_assignments','education_group_members','education_study_groups','education_scripture_references','education_lessons','education_course_modules'] as $table) Schema::dropIfExists($table);
    }
};
