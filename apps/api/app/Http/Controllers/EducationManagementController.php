<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EducationManagementController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->permission($request, 'education.view_dashboard');
        return response()->json(['data' => [
            'total_students' => DB::table('education_students')->whereNotIn('status', ['archived', 'withdrawn'])->count(),
            'active_students' => DB::table('education_students')->where('status', 'active')->count(),
            'total_teachers' => DB::table('education_teachers')->where('assignment_status', 'active')->count(),
            'active_classes' => DB::table('education_classes')->where('status', 'active')->count(),
            'today_classes' => DB::table('education_sessions')->whereDate('session_date', now()->toDateString())->whereNotIn('status', ['cancelled'])->count(),
            'today_attendance' => DB::table('education_attendance')->whereDate('created_at', now()->toDateString())->whereIn('status', ['present', 'late'])->count(),
            'pending_enrollments' => DB::table('education_enrollments')->whereIn('approval_status', ['pending', 'pending_approval'])->count(),
            'completed_courses' => DB::table('education_enrollments')->where('approval_status', 'completed')->count(),
            'recent_sessions' => DB::table('education_sessions')->join('education_classes', 'education_classes.id', '=', 'education_sessions.class_id')->select('education_sessions.id', 'education_sessions.session_number', 'education_sessions.session_date', 'education_sessions.status', 'education_sessions.lesson_title', 'education_classes.class_name')->orderByDesc('session_date')->limit(8)->get(),
        ]]);
    }

    public function departments(Request $request)
    {
        $this->permission($request, 'education.view');
        return response()->json(['data' => DB::table('education_departments')->orderBy('display_order')->orderBy('department_name')->get()]);
    }

    public function storeDepartment(Request $request)
    {
        $this->permission($request, 'education.manage_departments');
        $data = $request->validate(['department_code' => 'required|string|max:60', 'department_name' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'leader_member_id' => 'nullable|exists:members,id', 'minimum_age' => 'nullable|integer|min:0|max:120', 'maximum_age' => 'nullable|integer|min:0|max:120', 'display_order' => 'nullable|integer|min:0']);
        if (isset($data['minimum_age'], $data['maximum_age'])) abort_if($data['maximum_age'] < $data['minimum_age'], 422, 'Maximum age must be greater than or equal to minimum age.');
        abort_if(DB::table('education_departments')->where('department_code', $data['department_code'])->exists(), 422, 'Department code already exists.');
        $id = DB::table('education_departments')->insertGetId([...$data, 'department_code' => Str::upper($data['department_code']), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_departments')->find($id)], 201);
    }

    public function updateDepartment(Request $request, int $department)
    {
        $this->permission($request, 'education.manage_departments');
        $row = DB::table('education_departments')->where('id', $department)->firstOrFail();
        $data = $request->validate(['department_name' => 'sometimes|string|max:180', 'description' => 'nullable|string|max:3000', 'leader_member_id' => 'nullable|exists:members,id', 'minimum_age' => 'nullable|integer|min:0|max:120', 'maximum_age' => 'nullable|integer|min:0|max:120', 'display_order' => 'nullable|integer|min:0', 'status' => 'nullable|in:active,archived']);
        $min = $data['minimum_age'] ?? $row->minimum_age; $max = $data['maximum_age'] ?? $row->maximum_age;
        abort_if($min !== null && $max !== null && $max < $min, 422, 'Maximum age must be greater than or equal to minimum age.');
        DB::table('education_departments')->where('id', $department)->update([...$data, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_departments')->find($department)]);
    }

    public function classes(Request $request)
    {
        $this->permission($request, 'education.view');
        $query = DB::table('education_classes')->join('education_departments', 'education_departments.id', '=', 'education_classes.department_id')->select('education_classes.*', 'education_departments.department_name');
        if ($request->filled('status')) $query->where('education_classes.status', $request->string('status')->toString());
        return response()->json(['data' => $query->orderBy('class_name')->paginate(min($request->integer('per_page', 50), 100))]);
    }

    public function storeClass(Request $request)
    {
        $this->permission($request, 'education.manage_classes');
        $data = $request->validate(['department_id' => 'required|exists:education_departments,id', 'church_year_id' => 'nullable|exists:fellowship_years,id', 'class_code' => 'required|string|max:60', 'class_name' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'classroom_reference' => 'nullable|string|max:180', 'maximum_capacity' => 'nullable|integer|min:1|max:10000', 'start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date']);
        abort_if(DB::table('education_classes')->where('class_code', $data['class_code'])->exists(), 422, 'Class code already exists.');
        $id = DB::table('education_classes')->insertGetId([...$data, 'class_code' => Str::upper($data['class_code']), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_classes')->find($id)], 201);
    }

    public function students(Request $request)
    {
        $this->permission($request, 'education.view');
        $query = DB::table('education_students')->leftJoin('members', 'members.id', '=', 'education_students.member_id')->select('education_students.*', 'members.member_no');
        if ($request->filled('search')) { $search = $request->string('search')->toString(); $query->where(fn ($q) => $q->where('education_students.display_name', 'ilike', "%{$search}%")->orWhere('education_students.student_number', 'ilike', "%{$search}%")->orWhere('members.member_no', 'ilike', "%{$search}%")); }
        return response()->json(['data' => $query->latest('education_students.created_at')->paginate(min($request->integer('per_page', 50), 100))]);
    }

    public function storeStudent(Request $request)
    {
        $this->permission($request, 'education.manage_students');
        $data = $request->validate(['member_id' => 'nullable|exists:members,id', 'display_name' => 'required|string|max:180', 'preferred_language' => 'nullable|in:en,my,bilingual', 'birth_date' => 'nullable|date', 'guardian_reference' => 'nullable|string|max:180', 'registration_date' => 'required|date']);
        $student = DB::transaction(function () use ($data) { $number = 'EDU-'.now()->format('Y').'-'.str_pad((string) ((DB::table('education_students')->whereYear('created_at', now()->year)->lockForUpdate()->count()) + 1), 5, '0', STR_PAD_LEFT); $id = DB::table('education_students')->insertGetId([...$data, 'student_number' => $number, 'preferred_language' => $data['preferred_language'] ?? 'en', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]); return DB::table('education_students')->find($id); });
        return response()->json(['data' => $student], 201);
    }

    public function teachers(Request $request)
    {
        $this->permission($request, 'education.view');
        return response()->json(['data' => DB::table('education_teachers')->join('members', 'members.id', '=', 'education_teachers.member_id')->select('education_teachers.*', 'members.first_name', 'members.last_name', 'members.member_no')->where('education_teachers.assignment_status', 'active')->latest('education_teachers.created_at')->paginate(50)]);
    }

    public function storeTeacher(Request $request)
    {
        $this->permission($request, 'education.manage_teachers');
        $data = $request->validate(['member_id' => 'required|exists:members,id', 'teaching_skills' => 'nullable|string|max:2000', 'training_status' => 'nullable|string|max:60', 'start_date' => 'nullable|date']);
        abort_if(DB::table('education_teachers')->where('member_id', $data['member_id'])->where('assignment_status', 'active')->exists(), 422, 'This member is already an active teacher.');
        $number = 'EDU-T-'.now()->format('Y').'-'.str_pad((string) (DB::table('education_teachers')->count() + 1), 4, '0', STR_PAD_LEFT);
        $id = DB::table('education_teachers')->insertGetId([...$data, 'teacher_number' => $number, 'training_status' => $data['training_status'] ?? 'pending', 'assignment_status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_teachers')->find($id)], 201);
    }

    public function enroll(Request $request)
    {
        $this->permission($request, 'education.manage_enrollments');
        $data = $request->validate(['student_id' => 'required|exists:education_students,id', 'class_id' => 'nullable|exists:education_classes,id', 'course_id' => 'nullable|exists:education_courses,id', 'church_year_id' => 'nullable|exists:fellowship_years,id']);
        abort_if(!$data['class_id'] && !$data['course_id'], 422, 'A class or course is required.');
        if ($data['class_id']) { $active = DB::table('education_enrollments')->where('student_id', $data['student_id'])->where('class_id', $data['class_id'])->whereIn('approval_status', ['pending_approval', 'active'])->exists(); abort_if($active, 422, 'The student is already enrolled in this class.'); }
        $id = DB::table('education_enrollments')->insertGetId([...$data, 'enrollment_number' => 'ENR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'enrollment_date' => now()->toDateString(), 'approval_status' => 'pending_approval', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_enrollments')->find($id)], 201);
    }

    public function sessions(Request $request)
    {
        $this->permission($request, 'education.view');
        return response()->json(['data' => DB::table('education_sessions')->join('education_classes', 'education_classes.id', '=', 'education_sessions.class_id')->select('education_sessions.*', 'education_classes.class_name')->orderByDesc('session_date')->paginate(50)]);
    }

    public function storeSession(Request $request)
    {
        $this->permission($request, 'education.manage_sessions');
        $data = $request->validate(['class_id' => 'required|exists:education_classes,id', 'teacher_id' => 'nullable|exists:education_teachers,id', 'session_date' => 'required|date', 'start_at' => 'nullable|date_format:H:i', 'end_at' => 'nullable|date_format:H:i|after:start_at', 'lesson_title' => 'nullable|string|max:180']);
        $number = 'CLS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        $id = DB::table('education_sessions')->insertGetId([...$data, 'session_number' => $number, 'status' => 'planned', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('education_sessions')->find($id)], 201);
    }

    public function recordAttendance(Request $request, int $session)
    {
        $this->permission($request, 'education.record_attendance');
        $data = $request->validate(['student_id' => 'required|exists:education_students,id', 'status' => 'required|in:present,late,absent,excused,not_recorded', 'notes' => 'nullable|string|max:2000']);
        DB::table('education_attendance')->updateOrInsert(['session_id' => $session, 'student_id' => $data['student_id']], [...$data, 'recorded_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Education attendance recorded.']);
    }

    private function permission(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage church education.'); }
}
