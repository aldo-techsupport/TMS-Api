<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $readings = Reading::latest('measured_at')
            ->limit($request->get('limit', 50))
            ->get();

        return response()->json(['data' => $readings]);
    }

    public function latest(): JsonResponse
    {
        $reading = Reading::latest('measured_at')->first();
        return response()->json(['data' => $reading]);
    }

    public function byDevice(string $deviceId): JsonResponse
    {
        $readings = Reading::where('device_id', $deviceId)
            ->latest('measured_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $readings]);
    }
}
