<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves the explicitly verified member identity for a signed-in account.
 *
 * member_account_links is the current source of truth. The users.member_id
 * foreign key is retained as a backwards-compatible fallback for accounts
 * created before the link table was introduced.
 */
class MemberAccountResolver
{
    public function resolve(User $user): ?Member
    {
        $memberId = null;

        if (Schema::hasTable('member_account_links')) {
            $link = DB::table('member_account_links')->where('user_id', $user->id)->first();
            if ($link) {
                if ($link->status !== 'active') return null;
                $memberId = $link->member_id;
            }
        }

        if ($memberId === null && Schema::hasTable('user_member_links')) {
            $legacyLink = DB::table('user_member_links')->where('user_id', $user->id)->first();
            if ($legacyLink) {
                if (!$legacyLink->verified_at) return null;
                $memberId = $legacyLink->member_id;
            }
        }

        if ($memberId === null) {
            $memberId = $user->member_id;
            if ($memberId && Schema::hasTable('member_account_links') && DB::table('member_account_links')->where('member_id', $memberId)->where('status', 'active')->where('user_id', '!=', $user->id)->exists()) return null;
        }
        if (!$memberId) return null;

        $member = Member::find($memberId);
        if (!$member) return null;
        if ($user->church_id && $member->church_id && (int) $user->church_id !== (int) $member->church_id) return null;

        return $member;
    }

    public function linkedUser(Member $member): ?User
    {
        if (Schema::hasTable('member_account_links')) {
            $link = DB::table('member_account_links')->where('member_id', $member->id)->latest('id')->first();
            if ($link) return User::find($link->user_id);
        }

        if (Schema::hasTable('user_member_links')) {
            $legacyLink = DB::table('user_member_links')->where('member_id', $member->id)->latest('id')->first();
            if ($legacyLink) return User::find($legacyLink->user_id);
        }

        return User::where('member_id', $member->id)->first();
    }
}
