<?php

namespace App\Services;

class FuzzyService
{
    public function calculate(array $data): array
    {
        $current = $data['current'];
        $power = $data['power'];
        $temperature = $data['temperature'];
        $loading = $data['loading'] ?? ($current / 20 * 100);

        $tempScore = $this->fuzzifyTemperature($temperature);
        $loadScore = $this->fuzzifyLoading($loading);

        $healthIndex = round(($tempScore * 0.5) + ($loadScore * 0.5), 1);
        $remainingLife = round($healthIndex / 100 * 10, 1);

        $condition = 'BAIK';
        if ($healthIndex < 40) {
            $condition = 'BURUK';
        } elseif ($healthIndex < 70) {
            $condition = 'WASPADA';
        }

        return [
            'health_index' => $healthIndex,
            'remaining_life' => $remainingLife,
            'condition' => $condition,
        ];
    }

    private function fuzzifyTemperature(float $temp): float
    {
        if ($temp <= 40) return 100;
        if ($temp <= 60) return 100 - (($temp - 40) / 20 * 50);
        if ($temp <= 80) return 50 - (($temp - 60) / 20 * 50);
        return 0;
    }

    private function fuzzifyLoading(float $loading): float
    {
        if ($loading <= 50) return 100;
        if ($loading <= 80) return 100 - (($loading - 50) / 30 * 50);
        if ($loading <= 100) return 50 - (($loading - 80) / 20 * 50);
        return 0;
    }
}
