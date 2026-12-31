<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('launch_checklists')) Schema::create('launch_checklists', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('category'); $t->string('title');
            $t->string('status')->default('not_tested'); $t->text('evidence')->nullable(); $t->text('notes')->nullable();
            $t->string('responsible_role')->nullable(); $t->boolean('release_blocker')->default(false);
            $t->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('checked_at')->nullable(); $t->timestamps();
            $t->index(['status', 'release_blocker']);
        });
        if (!Schema::hasTable('uat_scenarios')) Schema::create('uat_scenarios', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('module'); $t->string('title'); $t->text('steps');
            $t->text('expected_result'); $t->string('status')->default('not_tested'); $t->string('severity')->default('medium');
            $t->string('required_role')->nullable(); $t->text('evidence')->nullable(); $t->timestamp('last_run_at')->nullable();
            $t->foreignId('last_run_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['module', 'status']);
        });
        if (!Schema::hasTable('uat_test_runs')) Schema::create('uat_test_runs', function (Blueprint $t) {
            $t->id(); $t->foreignId('scenario_id')->constrained('uat_scenarios')->cascadeOnDelete(); $t->string('status');
            $t->text('notes')->nullable(); $t->text('evidence')->nullable(); $t->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('started_at')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['scenario_id', 'status']);
        });
        if (!Schema::hasTable('release_defects')) Schema::create('release_defects', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->string('severity')->default('medium');
            $t->string('status')->default('open'); $t->text('description'); $t->text('resolution')->nullable(); $t->string('owner_role')->nullable();
            $t->foreignId('discovered_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('resolved_at')->nullable(); $t->timestamps();
            $t->index(['status', 'severity']);
        });
        if (!Schema::hasTable('church_configuration_items')) Schema::create('church_configuration_items', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('config_key')->unique(); $t->string('label');
            $t->json('value')->nullable(); $t->string('status')->default('pending'); $t->string('owner_role')->nullable(); $t->text('notes')->nullable();
            $t->foreignId('configured_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('configured_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('launch_training_progress')) Schema::create('launch_training_progress', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('audience'); $t->string('topic'); $t->string('status')->default('not_started');
            $t->unsignedTinyInteger('completion_percent')->default(0); $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamps();
            $t->unique(['audience', 'topic']);
        });
        if (!Schema::hasTable('launch_approvals')) Schema::create('launch_approvals', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('area'); $t->string('decision')->default('pending');
            $t->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete(); $t->text('notes')->nullable(); $t->timestamp('decided_at')->nullable(); $t->timestamps();
            $t->index(['area', 'decision']);
        });
        if (!Schema::hasTable('launch_support_incidents')) Schema::create('launch_support_incidents', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->string('severity')->default('medium'); $t->string('status')->default('open');
            $t->text('description'); $t->string('owner_role')->nullable(); $t->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable(); $t->timestamps(); $t->index(['status', 'severity']);
        });

        if (!Schema::hasTable('analytics_metric_definitions')) Schema::create('analytics_metric_definitions', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('name'); $t->string('name_my')->nullable(); $t->text('description');
            $t->string('source_module'); $t->text('calculation_definition'); $t->string('unit')->default('count'); $t->string('time_dimension')->nullable();
            $t->json('allowed_filters')->nullable(); $t->string('required_permission')->default('analytics.overview.view'); $t->string('privacy_classification')->default('internal');
            $t->string('refresh_policy')->default('on_request'); $t->unsignedInteger('version')->default(1); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('analytics_dashboards')) Schema::create('analytics_dashboards', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('name'); $t->string('name_my')->nullable(); $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('filters')->nullable(); $t->string('visibility')->default('private'); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('analytics_dashboard_widgets')) Schema::create('analytics_dashboard_widgets', function (Blueprint $t) {
            $t->id(); $t->foreignId('dashboard_id')->constrained('analytics_dashboards')->cascadeOnDelete(); $t->foreignId('metric_definition_id')->constrained('analytics_metric_definitions')->restrictOnDelete();
            $t->string('widget_type')->default('kpi'); $t->json('configuration')->nullable(); $t->unsignedInteger('display_order')->default(0); $t->timestamps();
        });
        if (!Schema::hasTable('analytics_filter_presets')) Schema::create('analytics_filter_presets', function (Blueprint $t) {
            $t->id(); $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete(); $t->string('name'); $t->json('filters'); $t->timestamps(); $t->unique(['owner_id', 'name']);
        });
        if (!Schema::hasTable('analytics_saved_reports')) Schema::create('analytics_saved_reports', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete(); $t->string('name'); $t->text('description')->nullable();
            $t->string('dataset'); $t->json('configuration'); $t->string('visibility')->default('private'); $t->string('status')->default('draft'); $t->timestamps(); $t->index(['owner_id', 'status']);
        });
        if (!Schema::hasTable('analytics_report_schedules')) Schema::create('analytics_report_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('report_id')->constrained('analytics_saved_reports')->cascadeOnDelete(); $t->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $t->string('frequency'); $t->string('timezone')->default('Asia/Yangon'); $t->timestamp('next_run_at')->nullable(); $t->json('recipients')->nullable();
            $t->string('format')->default('csv'); $t->string('status')->default('paused'); $t->timestamps(); $t->index(['status', 'next_run_at']);
        });
        if (!Schema::hasTable('analytics_export_records')) Schema::create('analytics_export_records', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete(); $t->string('dataset');
            $t->string('format'); $t->json('filters')->nullable(); $t->string('status')->default('queued'); $t->string('storage_key')->nullable(); $t->timestamp('expires_at')->nullable(); $t->timestamps();
            $t->index(['dataset', 'status', 'created_at']);
        });
        if (!Schema::hasTable('analytics_data_quality_checks')) Schema::create('analytics_data_quality_checks', function (Blueprint $t) {
            $t->id(); $t->string('code')->unique(); $t->string('name'); $t->text('definition'); $t->string('status')->default('active'); $t->timestamps();
        });
        if (!Schema::hasTable('analytics_data_quality_results')) Schema::create('analytics_data_quality_results', function (Blueprint $t) {
            $t->id(); $t->foreignId('check_id')->constrained('analytics_data_quality_checks')->cascadeOnDelete(); $t->string('status'); $t->unsignedInteger('issue_count')->default(0); $t->text('summary')->nullable();
            $t->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('checked_at'); $t->timestamps(); $t->index(['check_id', 'checked_at']);
        });
        if (!Schema::hasTable('analytics_audit_logs')) Schema::create('analytics_audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type')->nullable(); $t->string('resource_reference')->nullable();
            $t->text('change_summary')->nullable(); $t->timestamps(); $t->index(['action', 'created_at']);
        });

        $launchPermissions = ['launch.readiness.view', 'launch.readiness.manage', 'launch.uat.view', 'launch.uat.manage', 'launch.defects.manage', 'launch.configuration.manage', 'launch.approvals.manage', 'launch.training.view', 'launch.training.manage', 'launch.monitoring.view', 'launch.support.manage'];
        $analyticsPermissions = ['analytics.overview.view', 'analytics.executive.view', 'analytics.membership.view', 'analytics.worship.view', 'analytics.ministries.view', 'analytics.volunteers.view', 'analytics.education.view', 'analytics.finance.view', 'analytics.hr.view', 'analytics.assets.view', 'analytics.facilities.view', 'analytics.events.view', 'analytics.media.view', 'analytics.operations.view', 'analytics.security.view', 'analytics.data_quality.view', 'analytics.reports.create', 'analytics.reports.export', 'analytics.reports.schedule', 'analytics.dashboards.manage', 'analytics.settings.manage'];
        $permissions = array_merge($launchPermissions, $analyticsPermissions);
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $superAndAdmin = DB::table('roles')->whereIn('slug', ['super_admin', 'church_admin'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($superAndAdmin as $roleId) foreach ($permissionIds as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
        foreach (['pastor' => ['analytics.overview.view', 'analytics.executive.view', 'analytics.membership.view', 'analytics.worship.view', 'analytics.ministries.view', 'analytics.education.view'], 'finance_officer' => ['analytics.finance.view'], 'hr_manager' => ['analytics.hr.view']] as $role => $slugs) {
            $roleId = DB::table('roles')->where('slug', $role)->value('id'); if (!$roleId) continue;
            foreach (DB::table('permissions')->whereIn('slug', $slugs)->pluck('id') as $permissionId) DB::table('permission_role')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId], []);
        }

        $checklist = [
            ['release-readiness', 'Application routes and protected APIs verified', 'church_admin', true],
            ['release-readiness', 'Database migrations and rollback plan reviewed', 'church_admin', true],
            ['infrastructure', 'Docker, TLS, DNS, secrets and monitoring configured', 'deployment_operator', true],
            ['security', 'Authentication, MFA, RBAC and privacy UAT completed', 'security_admin', true],
            ['operations', 'Backups and isolated restore drill evidenced', 'operations_coordinator', true],
            ['training', 'Church staff training and handover completed', 'church_admin', false],
        ];
        foreach ($checklist as $index => [$category, $title, $role, $blocker]) DB::table('launch_checklists')->updateOrInsert(['reference' => 'YBC-LC-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)], ['category' => $category, 'title' => $title, 'responsible_role' => $role, 'release_blocker' => $blocker, 'updated_at' => now(), 'created_at' => now()]);
        $scenarios = [
            ['public', 'Public website smoke test', 'Open home, events, gallery, news and contact pages.', 'All public pages return expected HTTP responses without private data.', 'low'],
            ['authentication', 'Login, MFA and workspace authorization', 'Sign in with an isolated test account and open only assigned workspaces.', 'MFA, session tracking and permission denial behave as designed.', 'critical'],
            ['membership', 'Membership portal isolation', 'Open member profile, family and membership routes using an isolated account.', 'Only the signed-in member’s authorized records are visible.', 'high'],
            ['finance', 'Finance analytics authorization', 'Open finance analytics as an authorized reviewer and as a non-finance user.', 'Authorized aggregate data is available; unauthorized access is denied.', 'critical'],
            ['operations', 'Backup and restore evidence', 'Run an operator-approved backup verification and record isolated restore evidence.', 'Backup checksum and restore evidence are recorded without touching live records.', 'critical'],
        ];
        foreach ($scenarios as $index => [$module, $title, $steps, $expected, $severity]) DB::table('uat_scenarios')->updateOrInsert(['reference' => 'YBC-UAT-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)], ['module' => $module, 'title' => $title, 'steps' => $steps, 'expected_result' => $expected, 'severity' => $severity, 'updated_at' => now(), 'created_at' => now()]);
        $metrics = [
            ['active_members', 'Active Members', 'Membership', 'Count members with active status and no archive timestamp.', 'count', 'analytics.membership.view', 'internal'],
            ['new_members', 'New Members', 'Membership', 'Count active member records created during the selected period.', 'count', 'analytics.membership.view', 'internal'],
            ['worship_attendance', 'Recorded Worship Attendance', 'Worship', 'Count present attendance records attached to closed or completed sessions.', 'count', 'analytics.worship.view', 'internal'],
            ['active_ministries', 'Active Ministries', 'Ministries', 'Count ministries with active status.', 'count', 'analytics.ministries.view', 'internal'],
            ['education_enrollment', 'Approved Education Enrollment', 'Education', 'Count education enrollments with approved status.', 'count', 'analytics.education.view', 'confidential'],
            ['posted_income', 'Posted Income', 'Finance', 'Sum posted finance transactions; currency is not converted.', 'MMK', 'analytics.finance.view', 'confidential'],
            ['posted_expenses', 'Posted Expenses', 'Finance', 'Sum posted finance expense requests; currency is not converted.', 'MMK', 'analytics.finance.view', 'highly_restricted'],
            ['registered_assets', 'Registered Assets', 'Assets', 'Count non-archived church assets.', 'count', 'analytics.assets.view', 'internal'],
            ['open_incidents', 'Open Operational Incidents', 'Operations', 'Count open launch support and security incidents.', 'count', 'analytics.operations.view', 'confidential'],
            ['open_security_alerts', 'Open Security Alerts', 'Security', 'Count open security alerts without exposing alert payloads.', 'count', 'analytics.security.view', 'highly_restricted'],
        ];
        foreach ($metrics as [$code, $name, $source, $definition, $unit, $permission, $privacy]) DB::table('analytics_metric_definitions')->updateOrInsert(['code' => $code], ['name' => $name, 'description' => $definition, 'source_module' => $source, 'calculation_definition' => $definition, 'unit' => $unit, 'required_permission' => $permission, 'privacy_classification' => $privacy, 'allowed_filters' => json_encode(['date_range']), 'updated_at' => now(), 'created_at' => now()]);
        $quality = [['required_membership_status', 'Members have a supported status value', 'Check member status values against the membership lifecycle vocabulary.'], ['attendance_dates', 'Attendance records have session dates', 'Check attendance records resolve to dated sessions.'], ['finance_posted_amounts', 'Posted finance amounts are present', 'Check posted ledger rows have non-null decimal amounts.'], ['facility_booking_conflicts', 'Facility reservations do not overlap', 'Review overlapping confirmed facility bookings.']];
        foreach ($quality as [$code, $name, $definition]) DB::table('analytics_data_quality_checks')->updateOrInsert(['code' => $code], ['name' => $name, 'definition' => $definition, 'updated_at' => now(), 'created_at' => now()]);
    }

    public function down(): void
    {
        foreach (['analytics_audit_logs', 'analytics_data_quality_results', 'analytics_data_quality_checks', 'analytics_export_records', 'analytics_report_schedules', 'analytics_saved_reports', 'analytics_filter_presets', 'analytics_dashboard_widgets', 'analytics_dashboards', 'analytics_metric_definitions', 'launch_support_incidents', 'launch_approvals', 'launch_training_progress', 'church_configuration_items', 'release_defects', 'uat_test_runs', 'uat_scenarios', 'launch_checklists'] as $table) Schema::dropIfExists($table);
    }
};
