<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckController extends Controller
{
    /**
     * Report whether the API and its database connection are working.
     */
    public function __invoke(): JsonResponse
    {
        $databaseUp = true;

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            report($e);
            $databaseUp = false;
        }

        return response()->json([
            'status' => $databaseUp ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'database' => $databaseUp ? 'up' : 'down',
            'timestamp' => now()->toIso8601String(),
        ], $databaseUp ? 200 : 503);
    }
}