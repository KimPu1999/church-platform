<?php

namespace App\Services\Communication;

use Illuminate\Support\Facades\DB;

class RecipientEligibilityService
{
    public function resolve(object $campaign): array
    {
        $rules = is_array($campaign->audience_rules ?? null)
            ? $campaign->audience_rules
            : (json_decode($campaign->audience_rules ?? '[]', true) ?: []);
        $query = DB::table('users')->where('account_status', 'active');

        if ($campaign->audience_type === 'selected_users') {
            $ids = array_values(array_unique(array_map('intval', $rules['user_ids'] ?? [])));
            $query->whereIn('id', $ids ?: [0]);
        } elseif ($campaign->audience_type === 'church_members') {
            $query->whereIn('auth_role', ['church_member', 'fellowship_leader']);
        }

        $users = $query->get(['id']);
        $preference = match ($campaign->channel) {
            'email' => 'email_enabled', 'sms' => 'sms_enabled', 'push' => 'push_enabled', default => 'in_app_enabled',
        };
        $eligible = [];
        $excluded = ['inactive' => 0, 'preference_disabled' => 0, 'suppressed' => 0, 'consent_withdrawn' => 0];
        foreach ($users as $user) {
            $prefs = DB::table('communication_preferences')->where('user_id', $user->id)->first();
            if ($prefs && property_exists($prefs, $preference) && !$prefs->{$preference}) { $excluded['preference_disabled']++; continue; }
            if (DB::table('communication_suppressions')->where('user_id', $user->id)->where('channel', $campaign->channel)->whereIn('topic', ['general', $campaign->campaign_type])->exists()) { $excluded['suppressed']++; continue; }
            $consent = DB::table('communication_consents')->where('user_id', $user->id)->where('channel', $campaign->channel)->whereIn('topic', ['general', $campaign->campaign_type])->latest('updated_at')->first();
            if ($consent && $consent->status === 'withdrawn') { $excluded['consent_withdrawn']++; continue; }
            $eligible[] = (int) $user->id;
        }
        return ['user_ids' => $eligible, 'eligible_count' => count($eligible), 'candidate_count' => $users->count(), 'excluded' => $excluded];
    }
}
