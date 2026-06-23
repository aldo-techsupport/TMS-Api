<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthIndex;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function latest(): JsonResponse
    {
        $health = HealthIndex::with('reading')
            ->latest()
            ->first();

        return response()->json(['data' => $health]);
    }

    public function byDevice(string $deviceId): JsonResponse
    {
        $health = HealthIndex::where('device_id', $deviceId)
            ->with('reading')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $health]);
    }
}
