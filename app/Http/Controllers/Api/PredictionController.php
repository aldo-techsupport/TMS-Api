<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;
use Illuminate\Http\JsonResponse;

class PredictionController extends Controller
{
    public function latest(): JsonResponse
    {
        $prediction = Prediction::with('reading')
            ->latest()
            ->first();

        return response()->json(['data' => $prediction]);
    }

    public function byDevice(string $deviceId): JsonResponse
    {
        $predictions = Prediction::where('device_id', $deviceId)
            ->with('reading')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $predictions]);
    }
}
