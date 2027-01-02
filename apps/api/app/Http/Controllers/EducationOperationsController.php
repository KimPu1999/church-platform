<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EducationOperationsController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->allow($request, 'education.dashboard.view');
        return response()->json(['data' => [
            'total_students' => DB::table('education_students')->whereNotIn('status', ['archived', 'withdrawn'])->count(),
            'active_students' => DB::table('education_students')->where('status', 'active')->count(),
            'active_teachers' => DB::table('education_teachers')->where('assignment_status', 'active')->count(),
            'sunday_school_classes' => DB::table('education_classes')->where('status', 'active')->count(),
            'published_courses' => DB::table('education_courses')->where('status', 'published')->count(),
            'classes_this_week' => DB::table('education_sessions')->whereBetween('session_date', [today()->startOfWeek(), today()->endOfWeek()])->count(),
            'todays_attendance' => DB::table('education_attendance')->whereDate('updated_at', today())->whereIn('status', ['present', 'late'])->count(),
            'pending_enrollments' => DB::table('education_enrollments')->whereIn('approval_status', ['pending', 'pending_approval'])->count(),
            'assignments_awaiting_grading' => DB::table('education_submissions')->where('status', 'under_review')->count(),
            'certificates_issued' => DB::table('education_certificates')->where('status', 'issued')->count(),
            'active_discipleship_groups' => DB::table('education_programs')->where('status', 'active')->count(),
            'upcoming_classes' => DB::table('education_sessions')->join('education_classes', 'education_classes.id', '=', 'education_sessions.class_id')->where('session_date', '>=', today())->orderBy('session_date')->limit(8)->get(['education_sessions.id', 'session_date', 'start_at', 'lesson_title', 'education_classes.class_name']),
        ]]);
    }

    public function courses(Request $request)
    {
        $this->allow($request, 'education.courses.manage');
        $q = DB::table('education_courses')->select(['id', 'course_code', 'course_title', 'category', 'language', 'difficulty', 'status', 'approval_status', 'public_visible', 'capacity', 'created_at']);
        foreach (['status', 'category', 'language', 'approval_status'] as $filter) if ($request->filled($filter)) $q->where($filter, $request->input($filter));
        if ($request->filled('search')) $q->where('course_title', 'ilike', '%'.$request->string('search')->toString().'%');
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeCourse(Request $request)
    {
        $this->allow($request, 'education.courses.manage');
        $data = $request->validate(['course_code' => 'required|string|max:60', 'course_title' => 'required|string|max:180', 'description' => 'nullable|string|max:5000', 'category' => 'nullable|string|max:100', 'language' => 'nullable|in:en,my,bilingual', 'difficulty' => 'nullable|string|max:40', 'learning_objectives' => 'nullable|string|max:5000', 'prerequisites' => 'nullable|string|max:3000', 'estimated_duration_minutes' => 'nullable|integer|min:1', 'capacity' => 'nullable|integer|min:1', 'certificate_eligible' => 'nullable|boolean']);
        abort_if(DB::table('education_courses')->where('course_code', $data['course_code'])->exists(), 422, 'Course code already exists.');
        $id = DB::table('education_courses')->insertGetId([...$data, 'slug' => Str::slug($data['course_title'].'-'.$data['course_code']), 'status' => 'draft', 'approval_status' => 'not_submitted', 'language' => $data['language'] ?? 'en', 'public_visible' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'course_created', 'education_courses', $id);
        return response()->json(['data' => DB::table('education_courses')->where('id', $id)->first()], 201);
    }

    public function courseAction(Request $request, int $course, string $action)
    {
        $this->allow($request, 'education.courses.publish');
        abort_unless(in_array($action, ['submit', 'approve', 'publish', 'archive'], true), 404);
        $row = DB::table('education_courses')->where('id', $course)->firstOrFail();
        $updates = match ($action) { 'submit' => ['approval_status' => 'pending', 'status' => 'under_review'], 'approve' => ['approval_status' => 'approved', 'status' => 'approved'], 'publish' => ['approval_status' => 'approved', 'status' => 'published', 'public_visible' => true, 'published_at' => now()], default => ['status' => 'archived', 'public_visible' => false] };
        DB::table('education_courses')->where('id', $course)->update([...$updates, 'updated_at' => now()]);
        $this->audit($request, 'course_'.$action, 'education_courses', $course, ['previous_status' => $row->status]);
        return response()->json(['data' => DB::table('education_courses')->where('id', $course)->first()]);
    }

    public function classes(Request $request)
    {
        $this->allow($request, 'education.classes.manage');
        return response()->json(['data' => DB::table('education_classes')->leftJoin('education_departments', 'education_departments.id', '=', 'education_classes.department_id')->select('education_classes.*', 'education_departments.department_name')->when($request->filled('age_group'), fn ($q) => $q->where('age_group', $request->input('age_group')))->latest('education_classes.created_at')->paginate($this->perPage($request))]);
    }

    public function storeClass(Request $request)
    {
        $this->allow($request, 'education.classes.manage');
        $data = $request->validate(['department_id' => 'required|exists:education_departments,id', 'class_code' => 'required|string|max:60', 'class_name' => 'required|string|max:180', 'age_group' => 'nullable|string|max:80', 'teacher_id' => 'nullable|exists:education_teachers,id', 'assistant_teacher_id' => 'nullable|exists:education_teachers,id', 'classroom_reference' => 'nullable|string|max:180', 'maximum_capacity' => 'nullable|integer|min:1', 'meeting_schedule' => 'nullable|array', 'ministry_name' => 'nullable|string|max:180']);
        abort_if(DB::table('education_classes')->where('class_code', $data['class_code'])->exists(), 422, 'Class code already exists.');
        $id = DB::table('education_classes')->insertGetId([...$data, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_classes')->where('id', $id)->first()], 201);
    }

    public function enrollments(Request $request)
    {
        $this->allow($request, 'education.enrollments.manage');
        return response()->json(['data' => DB::table('education_enrollments')->join('education_students', 'education_students.id', '=', 'education_enrollments.student_id')->leftJoin('education_classes', 'education_classes.id', '=', 'education_enrollments.class_id')->leftJoin('education_courses', 'education_courses.id', '=', 'education_enrollments.course_id')->select(['education_enrollments.id', 'enrollment_number', 'approval_status', 'enrollment_date', 'education_students.display_name', 'education_classes.class_name', 'education_courses.course_title'])->when($request->filled('approval_status'), fn ($q) => $q->where('approval_status', $request->input('approval_status')))->latest('education_enrollments.created_at')->paginate($this->perPage($request))]);
    }

    public function enroll(Request $request)
    {
        $this->allow($request, 'education.enrollments.manage');
        $data = $request->validate(['student_id' => 'required|exists:education_students,id', 'class_id' => 'nullable|exists:education_classes,id', 'course_id' => 'nullable|exists:education_courses,id']);
        abort_if(!$data['class_id'] && !$data['course_id'], 422, 'A class or course is required.');
        $id = DB::transaction(function () use ($data) {
            $duplicate = DB::table('education_enrollments')->where('student_id', $data['student_id'])->when($data['class_id'] ?? null, fn ($q) => $q->where('class_id', $data['class_id']))->when($data['course_id'] ?? null, fn ($q) => $q->where('course_id', $data['course_id']))->whereNotIn('approval_status', ['withdrawn', 'cancelled'])->exists();
            abort_if($duplicate, 422, 'The student is already enrolled.');
            if (!empty($data['class_id'])) { $class = DB::table('education_classes')->where('id', $data['class_id'])->lockForUpdate()->first(); $count = DB::table('education_enrollments')->where('class_id', $data['class_id'])->whereIn('approval_status', ['active', 'enrolled'])->count(); abort_if($class?->maximum_capacity && $count >= $class->maximum_capacity, 422, 'The class is at capacity.'); }
            if (!empty($data['course_id'])) { $course = DB::table('education_courses')->where('id', $data['course_id'])->lockForUpdate()->first(); $count = DB::table('education_enrollments')->where('course_id', $data['course_id'])->whereIn('approval_status', ['active', 'enrolled'])->count(); abort_if($course?->capacity && $count >= $course->capacity, 422, 'The course is at capacity.'); }
            return DB::table('education_enrollments')->insertGetId([...$data, 'enrollment_number' => 'ENR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'enrollment_date' => today(), 'approval_status' => 'pending_approval', 'created_at' => now(), 'updated_at' => now()]);
        });
        $this->audit($request, 'enrollment_requested', 'education_enrollments', $id);
        return response()->json(['data' => DB::table('education_enrollments')->where('id', $id)->first()], 201);
    }

    public function enrollmentAction(Request $request, int $enrollment, string $action)
    {
        $this->allow($request, 'education.enrollments.manage');
        abort_unless(in_array($action, ['approve', 'waitlist', 'withdraw', 'complete'], true), 404);
        $status = ['approve' => 'active', 'waitlist' => 'waitlisted', 'withdraw' => 'withdrawn', 'complete' => 'completed'][$action];
        DB::table('education_enrollments')->where('id', $enrollment)->update(['approval_status' => $status, 'approved_by' => $request->user()->id, 'completed_at' => $status === 'completed' ? now() : null, 'updated_at' => now()]);
        $this->audit($request, 'enrollment_'.$action, 'education_enrollments', $enrollment);
        return response()->json(['message' => 'Enrollment '.$status.'.']);
    }

    public function attendance(Request $request, int $session)
    {
        $this->allow($request, 'education.attendance.record');
        $data = $request->validate(['student_id' => 'required|exists:education_students,id', 'status' => 'required|in:present,absent,late,excused,not_recorded', 'notes' => 'nullable|string|max:1000']);
        abort_unless(DB::table('education_sessions')->where('id', $session)->exists(), 404, 'Class session not found.');
        DB::table('education_attendance')->updateOrInsert(['session_id' => $session, 'student_id' => $data['student_id']], [...$data, 'recorded_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Attendance recorded.']);
    }

    public function studyGroups(Request $request)
    {
        $this->allow($request, 'education.classes.manage');
        return response()->json(['data' => DB::table('education_study_groups')->select(['id', 'reference', 'name', 'group_type', 'location', 'capacity', 'visibility', 'status', 'created_at'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeStudyGroup(Request $request)
    {
        $this->allow($request, 'education.classes.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'group_type' => 'required|string|max:80', 'leader_user_id' => 'nullable|exists:users,id', 'assistant_user_id' => 'nullable|exists:users,id', 'location' => 'nullable|string|max:180', 'meeting_schedule' => 'nullable|array', 'study_topic' => 'nullable|string|max:2000', 'capacity' => 'nullable|integer|min:1', 'visibility' => 'nullable|in:private,member,public']);
        $id = DB::table('education_study_groups')->insertGetId([...$data, 'reference' => 'YBC-STUDY-'.Str::upper(Str::random(8)), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_study_groups')->where('id', $id)->first()], 201);
    }

    public function assignments(Request $request)
    {
        $this->allow($request, 'education.assessments.manage');
        return response()->json(['data' => DB::table('education_assignments')->latest()->paginate($this->perPage($request))]);
    }

    public function storeAssignment(Request $request)
    {
        $this->allow($request, 'education.assessments.manage');
        $data = $request->validate(['course_id' => 'nullable|exists:education_courses,id', 'lesson_id' => 'nullable|exists:education_lessons,id', 'title' => 'required|string|max:220', 'instructions' => 'nullable|string|max:6000', 'due_on' => 'nullable|date', 'maximum_score' => 'nullable|numeric|min:0', 'submission_format' => 'nullable|string|max:40', 'rubric' => 'nullable|string|max:5000']);
        $id = DB::table('education_assignments')->insertGetId([...$data, 'status' => 'published', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_assignments')->where('id', $id)->first()], 201);
    }

    public function submitAssignment(Request $request, int $assignment)
    {
        $student = DB::table('education_students')->where('member_id', app(\App\Services\MemberAccountResolver::class)->resolve($request->user())?->id)->first();
        abort_unless($student, 403, 'No education student profile is linked to this account.');
        $data = $request->validate(['submission_text' => 'nullable|string|max:20000']);
        $id = DB::table('education_submissions')->updateOrInsert(['assignment_id' => $assignment, 'student_id' => $student->id], [...$data, 'submitted_at' => now(), 'status' => 'submitted', 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Assignment submitted.']);
    }

    public function gradeSubmission(Request $request, int $submission)
    {
        $this->allow($request, 'education.grades.publish');
        $data = $request->validate(['score' => 'required|numeric|min:0', 'feedback' => 'nullable|string|max:5000', 'status' => 'nullable|in:graded,revision_requested']);
        DB::table('education_submissions')->where('id', $submission)->update([...$data, 'graded_by' => $request->user()->id, 'status' => $data['status'] ?? 'graded', 'updated_at' => now()]);
        return response()->json(['message' => 'Submission graded.']);
    }

    public function certificates(Request $request)
    {
        $this->allow($request, 'education.certificates.issue');
        return response()->json(['data' => DB::table('education_certificates')->latest()->paginate($this->perPage($request))]);
    }

    public function issueCertificate(Request $request)
    {
        $this->allow($request, 'education.certificates.issue');
        $data = $request->validate(['student_id' => 'required|exists:education_students,id', 'course_id' => 'nullable|exists:education_courses,id', 'program_id' => 'nullable|exists:education_programs,id', 'completion_date' => 'required|date']);
        $id = DB::table('education_certificates')->insertGetId([...$data, 'certificate_number' => 'YBC-CERT-'.now()->format('Y').'-'.Str::upper(Str::random(8)), 'verification_token' => Str::random(48), 'authorized_signatory_id' => $request->user()->id, 'status' => 'issued', 'issued_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_certificates')->where('id', $id)->select(['certificate_number', 'verification_token', 'status', 'issued_at'])->first()], 201);
    }

    public function resources(Request $request)
    {
        $this->allow($request, 'education.resources.manage');
        return response()->json(['data' => DB::table('education_resources')->latest()->paginate($this->perPage($request))]);
    }

    public function storeResource(Request $request)
    {
        $this->allow($request, 'education.resources.manage');
        $data = $request->validate(['title' => 'required|string|max:220', 'description' => 'nullable|string|max:4000', 'resource_type' => 'required|string|max:60', 'language' => 'nullable|in:en,my,bilingual', 'file_path' => 'nullable|string|max:500', 'external_url' => 'nullable|url|max:500', 'license_information' => 'nullable|string|max:1000', 'access_scope' => 'required|in:public,enrolled,teacher']);
        $id = DB::table('education_resources')->insertGetId([...$data, 'review_status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_resources')->where('id', $id)->first()], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'education.reports.view');
        return response()->json(['data' => ['enrollment_by_course' => DB::table('education_enrollments')->join('education_courses', 'education_courses.id', '=', 'education_enrollments.course_id')->select('education_courses.course_title')->selectRaw('COUNT(*) as total')->groupBy('education_courses.course_title')->get(), 'attendance_by_status' => DB::table('education_attendance')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'teacher_workload' => DB::table('education_classes')->whereNotNull('teacher_id')->select('teacher_id')->selectRaw('COUNT(*) as total')->groupBy('teacher_id')->get(), 'certificate_issuance' => DB::table('education_certificates')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get()]]);
    }

    public function verifyCertificate(string $token)
    {
        $row = DB::table('education_certificates as c')->join('education_students as s', 's.id', '=', 'c.student_id')->leftJoin('education_courses as co', 'co.id', '=', 'c.course_id')->where('c.verification_token', $token)->where('c.status', 'issued')->select(['c.certificate_number', 'c.completion_date', 'c.issued_at', 'co.course_title', 's.display_name'])->first();
        abort_unless($row, 404, 'Certificate not found.');
        return response()->json(['data' => $row]);
    }

    public function memberDashboard(Request $request)
    {
        $student = $this->studentForUser($request);
        return response()->json(['data' => ['student' => ['id' => $student->id, 'display_name' => $student->display_name, 'preferred_language' => $student->preferred_language], 'enrollments' => DB::table('education_enrollments')->leftJoin('education_courses', 'education_courses.id', '=', 'education_enrollments.course_id')->leftJoin('education_classes', 'education_classes.id', '=', 'education_enrollments.class_id')->where('student_id', $student->id)->select(['education_enrollments.id', 'approval_status', 'enrollment_date', 'education_courses.course_title', 'education_classes.class_name'])->latest('enrollment_date')->get(), 'submissions' => DB::table('education_submissions')->join('education_assignments', 'education_assignments.id', '=', 'education_submissions.assignment_id')->where('student_id', $student->id)->select(['education_submissions.id', 'education_assignments.title', 'education_submissions.status', 'education_submissions.score', 'education_submissions.updated_at'])->latest('education_submissions.updated_at')->limit(10)->get()]]);
    }

    public function memberEnroll(Request $request)
    {
        $student = $this->studentForUser($request);
        $data = $request->validate(['class_id' => 'nullable|exists:education_classes,id', 'course_id' => 'nullable|exists:education_courses,id']);
        abort_if(!$data['class_id'] && !$data['course_id'], 422, 'A class or course is required.');
        abort_if(DB::table('education_enrollments')->where('student_id', $student->id)->when($data['class_id'] ?? null, fn ($q) => $q->where('class_id', $data['class_id']))->when($data['course_id'] ?? null, fn ($q) => $q->where('course_id', $data['course_id']))->whereNotIn('approval_status', ['withdrawn', 'cancelled'])->exists(), 422, 'You are already enrolled.');
        $id = DB::table('education_enrollments')->insertGetId([...$data, 'student_id' => $student->id, 'enrollment_number' => 'ENR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'enrollment_date' => today(), 'approval_status' => 'pending_approval', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_enrollments')->where('id', $id)->first()], 201);
    }

    private function studentForUser(Request $request): object
    {
        $member = app(\App\Services\MemberAccountResolver::class)->resolve($request->user());
        return DB::table('education_students')->where('member_id', $member?->id)->firstOrFail();
    }

    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('education.manage'), 403, 'You do not have permission to manage education.'); }
    private function audit(Request $request, string $action, string $type, ?int $id = null, array $metadata = []): void { DB::table('education_audit_logs')->insert(['actor_id' => $request->user()?->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
