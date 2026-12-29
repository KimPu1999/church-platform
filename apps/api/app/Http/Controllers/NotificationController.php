<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request) { $query = DB::table('notifications')->where('user_id', $request->user()->id)->latest(); return response()->json(['data' => $query->paginate(20), 'unread_count' => DB::table('notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->count()]); }
    public function read(Request $request, int $id) { $updated = DB::table('notifications')->where('id', $id)->where('user_id', $request->user()->id)->update(['read_at' => now(), 'updated_at' => now()]); abort_unless($updated, 404); return response()->noContent(); }
    public function readAll(Request $request) { DB::table('notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]); return response()->noContent(); }
}
