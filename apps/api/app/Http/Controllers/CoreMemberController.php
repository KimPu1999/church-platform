<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CoreMemberController extends Controller
{
    public function index(Request $request)
    {
        $this->permission($request, 'members.view');
        $query = Member::with('family')->whereNull('archived_at');
        $this->scope($query, $request);
        if ($request->filled('search')) { $term = $request->string('search')->toString(); $query->where(fn ($q) => $q->where('member_no', 'ilike', "%{$term}%")->orWhere('first_name', 'ilike', "%{$term}%")->orWhere('last_name', 'ilike', "%{$term}%")); }
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        return response()->json(['data' => $query->latest()->paginate(min(max($request->integer('per_page', 20), 1), 100))]);
    }

    public function store(Request $request)
    {
        $this->permission($request, 'members.create');
        $data = $request->validate(['first_name' => 'required|string|max:100', 'last_name' => 'nullable|string|max:100', 'myanmar_name' => 'nullable|string|max:120', 'preferred_name' => 'nullable|string|max:100', 'email' => 'nullable|email:rfc|max:180', 'phone' => 'nullable|string|max:30', 'status' => 'nullable|in:active,inactive,pending', 'family_id' => 'nullable|exists:families,id', 'joined_at' => 'nullable|date|before_or_equal:today', 'membership_type' => 'nullable|string|max:60', 'date_of_birth' => 'nullable|date|before:today', 'gender' => 'nullable|string|max:30', 'address_line' => 'nullable|string|max:255', 'city_or_township' => 'nullable|string|max:120', 'state_or_region' => 'nullable|string|max:120', 'country' => 'nullable|string|max:80']);
        $member = DB::transaction(function () use ($request, $data) {
            $data['member_no'] = $this->nextMemberNumber();
            $data['status'] = $data['status'] ?? 'active';
            $data['created_by'] = $request->user()->id;
            $data['updated_by'] = $request->user()->id;
            if (Schema::hasColumn('members', 'church_id')) $data['church_id'] = $request->user()->church_id;
            return Member::create($data);
        });
        return response()->json(['data' => $member->load('family')], 201);
    }

    public function show(Request $request, int $member)
    {
        $this->permission($request, 'members.view');
        $row = Member::with('family')->findOrFail($member);
        $this->assertScope($request, $row);
        return response()->json(['data' => $row]);
    }

    public function update(Request $request, int $member)
    {
        $this->permission($request, 'members.update');
        $row = Member::findOrFail($member);
        $this->assertScope($request, $row);
        $data = $request->validate(['first_name' => 'sometimes|string|max:100', 'last_name' => 'nullable|string|max:100', 'myanmar_name' => 'nullable|string|max:120', 'preferred_name' => 'nullable|string|max:100', 'email' => 'nullable|email:rfc|max:180', 'phone' => 'nullable|string|max:30', 'status' => 'sometimes|in:active,inactive,pending', 'family_id' => 'nullable|exists:families,id', 'joined_at' => 'nullable|date|before_or_equal:today', 'membership_type' => 'nullable|string|max:60', 'address_line' => 'nullable|string|max:255', 'city_or_township' => 'nullable|string|max:120', 'state_or_region' => 'nullable|string|max:120', 'country' => 'nullable|string|max:80']);
        $row->update([...$data, 'updated_by' => $request->user()->id]);
        return response()->json(['data' => $row->fresh('family')]);
    }

    private function nextMemberNumber(): string
    {
        $counter = DB::table('member_id_counters')->where('prefix', 'YBC-')->lockForUpdate()->first();
        if (!$counter) { DB::table('member_id_counters')->insert(['prefix' => 'YBC-', 'next_number' => 2, 'padding' => 6, 'created_at' => now(), 'updated_at' => now()]); return 'YBC-000001'; }
        DB::table('member_id_counters')->where('id', $counter->id)->update(['next_number' => $counter->next_number + 1, 'updated_at' => now()]);
        return $counter->prefix.str_pad((string) $counter->next_number, $counter->padding, '0', STR_PAD_LEFT);
    }

    private function scope($query, Request $request): void { if (Schema::hasColumn('members', 'church_id') && $request->user()->church_id) $query->where('church_id', $request->user()->church_id); }
    private function assertScope(Request $request, Member $member): void { if (Schema::hasColumn('members', 'church_id') && $request->user()->church_id) abort_unless((int) $member->church_id === (int) $request->user()->church_id, 404, 'Member not found.'); }
    private function permission(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage members.'); }
}
