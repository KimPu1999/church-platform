<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('prayer_settings')) {
            Schema::create('prayer_settings', function (Blueprint $t) {
                $t->id();
                $t->string('key')->unique();
                $t->json('value')->nullable();
                $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });
        }

        if (Schema::hasTable('prayer_request_categories')) {
            Schema::table('prayer_request_categories', function (Blueprint $t) {
                if (!Schema::hasColumn('prayer_request_categories', 'code')) $t->string('code')->nullable()->unique();
                if (!Schema::hasColumn('prayer_request_categories', 'slug')) $t->string('slug')->nullable();
                if (!Schema::hasColumn('prayer_request_categories', 'parent_category_id')) $t->foreignId('parent_category_id')->nullable()->constrained('prayer_request_categories')->nullOnDelete();
                if (!Schema::hasColumn('prayer_request_categories', 'display_order')) $t->unsignedInteger('display_order')->default(0);
            });
            DB::table('prayer_request_categories')->orderBy('id')->each(function ($category) {
                DB::table('prayer_request_categories')->where('id', $category->id)->update([
                    'code' => $category->code ?: 'PRAYER_CAT_'.$category->id,
                    'slug' => $category->slug ?: 'prayer-category-'.$category->id,
                    'display_order' => $category->display_order ?? $category->id,
                ]);
            });
        }

        if (Schema::hasTable('prayer_requests')) {
            Schema::table('prayer_requests', function (Blueprint $t) {
                if (!Schema::hasColumn('prayer_requests', 'request_number')) $t->string('request_number')->nullable()->unique();
                if (!Schema::hasColumn('prayer_requests', 'requester_reference')) $t->string('requester_reference')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'visibility_level')) $t->string('visibility_level')->default('private_requester');
                if (!Schema::hasColumn('prayer_requests', 'consent_reference')) $t->string('consent_reference')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'sharing_consent')) $t->boolean('sharing_consent')->default(false);
                if (!Schema::hasColumn('prayer_requests', 'follow_up_consent')) $t->boolean('follow_up_consent')->default(false);
                if (!Schema::hasColumn('prayer_requests', 'review_status')) $t->string('review_status')->default('not_required');
                if (!Schema::hasColumn('prayer_requests', 'assigned_coordinator_id')) $t->foreignId('assigned_coordinator_id')->nullable()->constrained('users')->nullOnDelete();
                if (!Schema::hasColumn('prayer_requests', 'public_summary')) $t->text('public_summary')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'public_summary_status')) $t->string('public_summary_status')->default('not_requested');
                if (!Schema::hasColumn('prayer_requests', 'public_published_at')) $t->timestamp('public_published_at')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'public_withdrawn_at')) $t->timestamp('public_withdrawn_at')->nullable();
                if (!Schema::hasColumn('prayer_requests', 'closed_at')) $t->timestamp('closed_at')->nullable();
            });
            DB::table('prayer_requests')->whereNull('request_number')->orderBy('id')->each(function ($request) {
                DB::table('prayer_requests')->where('id', $request->id)->update(['request_number' => 'PR-'.str_pad((string) $request->id, 8, '0', STR_PAD_LEFT)]);
            });
        }

        if (!Schema::hasTable('prayer_approvals')) {
            Schema::create('prayer_approvals', function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->nullable()->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('prayer_testimony_id')->nullable()->constrained('prayer_testimonies')->cascadeOnDelete();
                $t->string('review_type');
                $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('decision')->default('pending');
                $t->text('decision_reason')->nullable();
                $t->json('reviewed_version')->nullable();
                $t->timestamp('decided_at')->nullable();
                $t->timestamps();
                $t->index(['review_type', 'decision']);
            });
        }

        if (!Schema::hasTable('prayer_access_logs')) {
            Schema::create('prayer_access_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('action');
                $t->string('access_scope')->nullable();
                $t->ipAddress('ip_address')->nullable();
                $t->timestamps();
                $t->index(['prayer_request_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('prayer_chain_schedules')) {
            Schema::create('prayer_chain_schedules', function (Blueprint $t) {
                $t->id();
                $t->string('chain_code')->unique();
                $t->string('name');
                $t->text('description')->nullable();
                $t->string('chain_type')->default('weekly');
                $t->date('starts_on');
                $t->date('ends_on')->nullable();
                $t->string('timezone', 60)->default('Asia/Yangon');
                $t->string('status')->default('active');
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('prayer_chain_slots')) {
            Schema::create('prayer_chain_slots', function (Blueprint $t) {
                $t->id();
                $t->foreignId('chain_id')->constrained('prayer_chain_schedules')->cascadeOnDelete();
                $t->foreignId('volunteer_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('starts_at');
                $t->timestamp('ends_at');
                $t->string('status')->default('open');
                $t->timestamp('confirmed_at')->nullable();
                $t->timestamps();
                $t->unique(['chain_id', 'starts_at']);
            });
        }

        if (!Schema::hasTable('prayer_meetings')) {
            Schema::create('prayer_meetings', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->text('description')->nullable();
                $t->timestamp('starts_at');
                $t->timestamp('ends_at')->nullable();
                $t->string('location')->nullable();
                $t->foreignId('leader_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('visibility')->default('church_members');
                $t->string('status')->default('scheduled');
                $t->timestamps();
                $t->index(['starts_at', 'status']);
            });
        }
        if (!Schema::hasTable('prayer_meeting_agenda_items')) {
            Schema::create('prayer_meeting_agenda_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('meeting_id')->constrained('prayer_meetings')->cascadeOnDelete();
                $t->string('title');
                $t->text('notes')->nullable();
                $t->unsignedInteger('display_order')->default(0);
                $t->timestamps();
            });
        }

        if (!Schema::hasTable('prayer_intercessory_groups')) {
            Schema::create('prayer_intercessory_groups', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->text('description')->nullable();
                $t->foreignId('leader_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('status')->default('active');
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('prayer_intercessory_members')) {
            Schema::create('prayer_intercessory_members', function (Blueprint $t) {
                $t->id();
                $t->foreignId('group_id')->constrained('prayer_intercessory_groups')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->date('starts_on')->nullable();
                $t->date('ends_on')->nullable();
                $t->string('status')->default('active');
                $t->timestamps();
                $t->unique(['group_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('prayer_confidential_notes')) {
            Schema::create('prayer_confidential_notes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $t->text('note_ciphertext');
                $t->string('visibility_scope')->default('pastoral');
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('prayer_answered_records')) {
            Schema::create('prayer_answered_records', function (Blueprint $t) {
                $t->id();
                $t->foreignId('prayer_request_id')->constrained('prayer_requests')->cascadeOnDelete();
                $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->text('summary');
                $t->text('summary_my')->nullable();
                $t->boolean('share_consent')->default(false);
                $t->string('status')->default('pending_review');
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('prayer_resources')) {
            Schema::create('prayer_resources', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->text('description')->nullable();
                $t->string('resource_type')->default('guide');
                $t->string('url')->nullable();
                $t->string('visibility')->default('church_members');
                $t->string('status')->default('draft');
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
            });
        }

        $defaults = [
            'ministry_name' => 'Church Prayer Ministry',
            'default_visibility' => 'private_requester',
            'request_review_required' => true,
            'anonymous_requests_enabled' => true,
            'public_sharing_enabled' => false,
            'follow_up_consent_required' => true,
            'default_timezone' => 'Asia/Yangon',
        ];
        foreach ($defaults as $key => $value) {
            DB::table('prayer_settings')->insertOrIgnore(['key' => $key, 'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (['prayer_resources', 'prayer_answered_records', 'prayer_confidential_notes', 'prayer_intercessory_members', 'prayer_intercessory_groups', 'prayer_meeting_agenda_items', 'prayer_meetings', 'prayer_chain_slots', 'prayer_chain_schedules', 'prayer_access_logs', 'prayer_approvals', 'prayer_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
