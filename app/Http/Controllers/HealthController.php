<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class HealthController extends Controller
{
    public function live(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    public function ready(): JsonResponse
    {
        try {
            DB::select('select 1');

            $cacheKey = 'health:ready:'.bin2hex(random_bytes(8));
            Cache::put($cacheKey, true, 10);

            if (Cache::get($cacheKey) !== true) {
                throw new \RuntimeException('Cache readiness check failed.');
            }

            Cache::forget($cacheKey);
            Queue::size('default');

            return response()->json(['status' => 'ready']);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['status' => 'not_ready'], 503);
        }
    }

    public function queue(): JsonResponse
    {
        $queues = [];
        foreach (['default', 'high', 'low'] as $queue) {
            $queues[$queue] = (int) Queue::size($queue);
        }

        $failed = DB::table('failed_jobs')->count();

        return response()->json([
            'queues' => $queues,
            'failed_jobs' => $failed,
        ]);
    }
}
