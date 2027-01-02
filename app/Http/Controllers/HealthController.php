<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

            return response()->json(['status' => 'ready']);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['status' => 'not_ready'], 503);
        }
    }
}
