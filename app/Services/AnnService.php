<?php

namespace App\Services;

class AnnService
{
    public function predict(array $data): array
    {
        $voltage = $data['voltage'];
        $current = $data['current'];
        $power = $data['power'];
        $powerFactor = $data['power_factor'];
        $temperature = $data['temperature'];

        $predictedCurrent = $current * 1.05 + ($temperature * 0.01);

        $spikeStatus = 'NORMAL';
        if ($predictedCurrent > $current * 1.3) {
            $spikeStatus = 'CRITICAL';
        } elseif ($predictedCurrent > $current * 1.15) {
            $spikeStatus = 'WARNING';
        }

        return [
            'predicted_current' => round($predictedCurrent, 2),
            'spike_status' => $spikeStatus,
        ];
    }
}
