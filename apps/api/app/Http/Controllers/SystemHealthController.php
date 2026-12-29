<?php

namespace App\Http\Controllers;

use App\Services\SystemHealth\SystemHealthService;
use Illuminate\Http\Request;

class SystemHealthController extends Controller
{
    public function __construct(private readonly SystemHealthService $health) {}

    public function show(Request $request)
    {
        abort_unless($request->user()?->hasPermission('system_health.view'), 403, 'You do not have permission to view system health.');
        return response()->json(['data' => $this->health->check()]);
    }

    public function publicHealth()
    {
        return response()->json(['status' => 'ok', 'service' => 'church-platform-api', 'timestamp' => now()->toIso8601String()]);
    }
}
