<?php
namespace App\Http\Controllers;
use App\Models\Family;
use Illuminate\Http\Request;

class FamilyController extends Controller
{
    public function index() { return Family::withCount('members')->latest()->paginate(20); }
    public function store(Request $request) { return response()->json(Family::create($request->validate(['name'=>'required|string|max:150','address'=>'nullable|string|max:255','phone'=>'nullable|string|max:30'])), 201); }
    public function show(Family $family) { return $family->load('members'); }
    public function update(Request $request, Family $family) { $family->update($request->validate(['name'=>'sometimes|string|max:150','address'=>'nullable|string|max:255','phone'=>'nullable|string|max:30'])); return $family->fresh(); }
    public function destroy(Family $family) { $family->delete(); return response()->noContent(); }
}
