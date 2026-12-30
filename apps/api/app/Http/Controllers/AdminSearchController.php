<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->hasPermission('reports.view'), 403, 'You do not have permission to search administration records.');
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) return response()->json(['data' => []]);
        $term = '%'.$query.'%';
        $results = collect();
        $results = $results->merge(DB::table('members')->select('id', DB::raw("CONCAT(first_name, ' ', COALESCE(last_name, '')) as title"), DB::raw("'Member' as type"))->where(fn ($q) => $q->where('first_name', 'ilike', $term)->orWhere('last_name', 'ilike', $term)->orWhere('member_no', 'ilike', $term))->limit(5)->get()->map(fn ($row) => ['id' => $row->id, 'title' => trim($row->title), 'type' => $row->type, 'href' => '/admin/members/'.$row->id]));
        $results = $results->merge(DB::table('fellowships')->select('id', 'name as title')->where('name', 'ilike', $term)->limit(5)->get()->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'type' => 'Fellowship', 'href' => '/admin/fellowships/'.$row->id]));
        $results = $results->merge(DB::table('events')->select('id', 'title')->where('title', 'ilike', $term)->limit(5)->get()->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'type' => 'Event', 'href' => '/admin/events/'.$row->id]));
        $results = $results->merge(DB::table('announcements')->select('id', 'title')->where('title', 'ilike', $term)->limit(5)->get()->map(fn ($row) => ['id' => $row->id, 'title' => $row->title, 'type' => 'Announcement', 'href' => '/admin/announcements/'.$row->id]));
        return response()->json(['data' => $results->take(20)->values()]);
    }
}
