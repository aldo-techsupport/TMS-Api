<?php

namespace App\Console\Commands;

use App\Models\HealthIndex;
use App\Models\Prediction;
use App\Models\Reading;
use App\Services\AnnService;
use App\Services\FuzzyService;
use Illuminate\Console\Command;
use PhpMqtt\Client\Facades\MQTT;

class MqttListenerCommand extends Command
{
    protected $signature = 'mqtt:listen';
    protected $description = 'Subscribe ke MQTT broker dan simpan data transformator';

    public function handle(AnnService $ann, FuzzyService $fuzzy): void
    {
        $this->info('MQTT Listener started...');

        $mqtt = MQTT::connection();

        $mqtt->subscribe('trafo/+/data', function (string $topic, string $message) use ($ann, $fuzzy) {
            $this->info("Received on [{$topic}]: {$message}");

            $payload = json_decode($message, true);
            if (!$payload) {
                $this->error('Invalid JSON payload');
                return;
            }

            $reading = Reading::create([
                'device_id' => $payload['device_id'],
                'measured_at' => $payload['timestamp'],
                'voltage' => $payload['voltage'],
                'current' => $payload['current'],
                'power' => $payload['power'],
                'energy' => $payload['energy'],
                'frequency' => $payload['frequency'],
                'power_factor' => $payload['power_factor'],
                'temperature' => $payload['temperature'],
            ]);

            $annResult = $ann->predict($payload);
            Prediction::create([
                'reading_id' => $reading->id,
                'device_id' => $payload['device_id'],
                'predicted_current' => $annResult['predicted_current'],
                'spike_status' => $annResult['spike_status'],
            ]);

            $fuzzyResult = $fuzzy->calculate($payload);
            HealthIndex::create([
                'reading_id' => $reading->id,
                'device_id' => $payload['device_id'],
                'health_index' => $fuzzyResult['health_index'],
                'remaining_life' => $fuzzyResult['remaining_life'],
                'condition' => $fuzzyResult['condition'],
            ]);

            $this->info("Saved → Spike: {$annResult['spike_status']} | Condition: {$fuzzyResult['condition']}");
        }, 1);

        $mqtt->loop(true);
    }
}
