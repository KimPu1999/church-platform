<?php

namespace App\Services\SystemHealth;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class SystemHealthService
{
    public function check(): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'application' => ['status' => 'ok', 'environment' => config('app.env'), 'debug' => (bool) config('app.debug')],
            'postgresql' => $this->database(),
            'redis' => $this->redis(),
            'queue' => ['status' => config('queue.default') ? 'configured' : 'warning', 'connection' => config('queue.default')],
            'scheduler' => ['status' => 'configured', 'note' => 'Scheduler heartbeat requires the Laravel scheduler process.'],
            'storage' => ['status' => is_writable(storage_path()) ? 'ok' : 'warning', 'writable' => is_writable(storage_path())],
        ];
    }

    private function database(): array
    {
        try { DB::select('select 1'); return ['status' => 'ok', 'driver' => config('database.default')]; }
        catch (\Throwable $e) { return ['status' => 'failed', 'driver' => config('database.default'), 'message' => 'Database connection failed.']; }
    }

    private function redis(): array
    {
        try { Redis::connection()->ping(); return ['status' => 'ok', 'host' => config('database.redis.default.host')]; }
        catch (\Throwable $e) { return ['status' => 'failed', 'message' => 'Redis connection failed.']; }
    }
}
