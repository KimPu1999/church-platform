<?php
namespace App\Http\Controllers;
use App\Models\Announcement;
use Illuminate\Http\Request;
class AnnouncementController extends Controller { public function index() { return Announcement::latest('published_at')->paginate(20); } public function store(Request $request) { return response()->json(Announcement::create($request->validate(['title'=>'required|string|max:200','body'=>'required|string','published_at'=>'nullable|date','is_published'=>'boolean'])), 201); } public function show(Announcement $announcement) { return $announcement; } public function update(Request $request, Announcement $announcement) { $announcement->update($request->validate(['title'=>'sometimes|string|max:200','body'=>'sometimes|string','published_at'=>'nullable|date','is_published'=>'boolean'])); return $announcement->fresh(); } public function destroy(Announcement $announcement) { $announcement->delete(); return response()->noContent(); } }
