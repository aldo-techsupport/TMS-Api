# Laravel MQTT Flutter — Transformer Monitoring System

## Overview

Sistem monitoring transformator berbasis IoT menggunakan:
- **ESP32** → mengirim data sensor via MQTT
- **Laravel** → subscribe MQTT + REST API + simpan database
- **Flutter** → konsumsi REST API untuk dashboard monitoring
- **ANN Backpropagation** → prediksi current spike (di Laravel)
- **Fuzzy Logic** → health index transformator (di Laravel)

---

## Stack & Versi

| Komponen | Versi | Keterangan |
|---|---|---|
| php-mqtt/client | ^2.0 | MQTT subscriber |
| MQTT Broker | EMQX Cloud | Free tier tersedia |
| Database | MySQL 8.0 | |
| Flutter | >= 3.x | |
| ESP32 firmware | Arduino/IDF | JSON via MQTT |

---

## Struktur Project Laravel

```
laravel-trafo/
├── app/
│   ├── Console/Commands/
│   │   └── MqttListenerCommand.php     ← subscriber MQTT (artisan command)
│   ├── Http/Controllers/Api/
│   │   ├── ReadingController.php       ← data sensor mentah
│   │   ├── PredictionController.php    ← hasil ANN
│   │   └── HealthController.php        ← hasil Fuzzy
│   ├── Models/
│   │   ├── Reading.php
│   │   ├── Prediction.php
│   │   └── HealthIndex.php
│   └── Services/
│       ├── AnnService.php              ← logika ANN Backpropagation
│       └── FuzzyService.php            ← logika Fuzzy Health Index
├── database/migrations/
│   ├── xxxx_create_readings_table.php
│   ├── xxxx_create_predictions_table.php
│   └── xxxx_create_health_indexes_table.php
└── routes/
    └── api.php
```

---

## Step 1 — Install Dependencies

```bash
composer require php-mqtt/laravel-client
php artisan vendor:publish --provider="PhpMqtt\Client\MqttClientServiceProvider"
```

Tambahkan ke `.env`:

```env
MQTT_HOST=your-broker.emqx.cloud
MQTT_PORT=8883
MQTT_USERNAME=your_username
MQTT_PASSWORD=your_password
MQTT_CLIENT_ID=laravel_trafo_listener
MQTT_TLS_ENABLED=true
```

---

## Step 2 — Migration Database

Jalankan perintah berikut untuk membuat migration:

```bash
php artisan make:migration create_readings_table
php artisan make:migration create_predictions_table
php artisan make:migration create_health_indexes_table
```

### `create_readings_table`

```php
Schema::create('readings', function (Blueprint $table) {
    $table->id();
    $table->string('device_id');           // "TRF01"
    $table->timestamp('measured_at');      // dari ESP32
    $table->float('voltage');              // Volt
    $table->float('current');              // Ampere
    $table->float('power');                // Watt
    $table->float('energy');               // kWh
    $table->float('frequency');            // Hz
    $table->float('power_factor');         // 0-1
    $table->float('temperature');          // °C
    $table->timestamps();
});
```

### `create_predictions_table` (Output ANN)

```php
Schema::create('predictions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('reading_id')->constrained()->onDelete('cascade');
    $table->string('device_id');
    $table->float('predicted_current');    // hasil prediksi ANN
    $table->enum('spike_status', ['NORMAL', 'WARNING', 'CRITICAL']);
    $table->timestamps();
});
```

### `create_health_indexes_table` (Output Fuzzy)

```php
Schema::create('health_indexes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('reading_id')->constrained()->onDelete('cascade');
    $table->string('device_id');
    $table->float('health_index');         // 0-100
    $table->float('remaining_life');       // tahun
    $table->enum('condition', ['BAIK', 'WASPADA', 'BURUK']);
    $table->timestamps();
});
```

```bash
php artisan migrate
```

---

## Step 3 — Models

```bash
php artisan make:model Reading
php artisan make:model Prediction
php artisan make:model HealthIndex
```

### `app/Models/Reading.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reading extends Model
{
    protected $fillable = [
        'device_id', 'measured_at', 'voltage', 'current',
        'power', 'energy', 'frequency', 'power_factor', 'temperature',
    ];

    protected $casts = [
        'measured_at' => 'datetime',
    ];

    public function prediction()
    {
        return $this->hasOne(Prediction::class);
    }

    public function healthIndex()
    {
        return $this->hasOne(HealthIndex::class);
    }
}
```

---

## Step 4 — Services (ANN & Fuzzy)

```bash
mkdir app/Services
touch app/Services/AnnService.php
touch app/Services/FuzzyService.php
```

### `app/Services/AnnService.php`

```php
<?php
namespace App\Services;

class AnnService
{
    /**
     * Prediksi arus berikutnya menggunakan ANN Backpropagation sederhana.
     * Ganti implementasi ini dengan model trained yang sesungguhnya.
     *
     * Input:  voltage, current, power, power_factor, temperature
     * Output: predicted_current, spike_status
     */
    public function predict(array $data): array
    {
        // TODO: ganti dengan model ANN trained (bisa load weights dari JSON/DB)
        $voltage      = $data['voltage'];
        $current      = $data['current'];
        $power        = $data['power'];
        $powerFactor  = $data['power_factor'];
        $temperature  = $data['temperature'];

        // Contoh placeholder — implementasi aktual sesuai hasil training
        $predictedCurrent = $current * 1.05 + ($temperature * 0.01);

        $spikeStatus = 'NORMAL';
        if ($predictedCurrent > $current * 1.3) {
            $spikeStatus = 'CRITICAL';
        } elseif ($predictedCurrent > $current * 1.15) {
            $spikeStatus = 'WARNING';
        }

        return [
            'predicted_current' => round($predictedCurrent, 2),
            'spike_status'      => $spikeStatus,
        ];
    }
}
```

### `app/Services/FuzzyService.php`

```php
<?php
namespace App\Services;

class FuzzyService
{
    /**
     * Hitung Health Index transformator menggunakan Fuzzy Logic.
     *
     * Input:  current, power, temperature, loading (%)
     * Output: health_index (0-100), remaining_life (tahun), condition
     */
    public function calculate(array $data): array
    {
        $current     = $data['current'];
        $power       = $data['power'];
        $temperature = $data['temperature'];
        $loading     = $data['loading'] ?? ($current / 20 * 100); // estimasi loading %

        // Fuzzifikasi Temperatur
        $tempScore = $this->fuzzifyTemperature($temperature);

        // Fuzzifikasi Loading
        $loadScore = $this->fuzzifyLoading($loading);

        // Agregasi → Health Index
        $healthIndex   = round(($tempScore * 0.5) + ($loadScore * 0.5), 1);
        $remainingLife = round($healthIndex / 100 * 10, 1); // max 10 tahun

        $condition = 'BAIK';
        if ($healthIndex < 40) {
            $condition = 'BURUK';
        } elseif ($healthIndex < 70) {
            $condition = 'WASPADA';
        }

        return [
            'health_index'   => $healthIndex,
            'remaining_life' => $remainingLife,
            'condition'      => $condition,
        ];
    }

    private function fuzzifyTemperature(float $temp): float
    {
        if ($temp <= 40)       return 100;
        if ($temp <= 60)       return 100 - (($temp - 40) / 20 * 50);
        if ($temp <= 80)       return 50 - (($temp - 60) / 20 * 50);
        return 0;
    }

    private function fuzzifyLoading(float $loading): float
    {
        if ($loading <= 50)    return 100;
        if ($loading <= 80)    return 100 - (($loading - 50) / 30 * 50);
        if ($loading <= 100)   return 50 - (($loading - 80) / 20 * 50);
        return 0;
    }
}
```

---

## Step 5 — MQTT Listener Command

```bash
php artisan make:command MqttListenerCommand
```

### `app/Console/Commands/MqttListenerCommand.php`

```php
<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpMqtt\Client\Facades\MQTT;
use App\Models\Reading;
use App\Models\Prediction;
use App\Models\HealthIndex;
use App\Services\AnnService;
use App\Services\FuzzyService;

class MqttListenerCommand extends Command
{
    protected $signature   = 'mqtt:listen';
    protected $description = 'Subscribe ke MQTT broker dan simpan data transformator';

    public function handle(AnnService $ann, FuzzyService $fuzzy): void
    {
        $this->info('MQTT Listener started...');

        $mqtt = MQTT::connection();

        // Subscribe topic: trafo/{device_id}/data
        $mqtt->subscribe('trafo/+/data', function (string $topic, string $message) use ($ann, $fuzzy) {
            $this->info("Received on [{$topic}]: {$message}");

            $payload = json_decode($message, true);
            if (!$payload) {
                $this->error('Invalid JSON payload');
                return;
            }

            // 1. Simpan raw reading
            $reading = Reading::create([
                'device_id'    => $payload['device_id'],
                'measured_at'  => $payload['timestamp'],
                'voltage'      => $payload['voltage'],
                'current'      => $payload['current'],
                'power'        => $payload['power'],
                'energy'       => $payload['energy'],
                'frequency'    => $payload['frequency'],
                'power_factor' => $payload['power_factor'],
                'temperature'  => $payload['temperature'],
            ]);

            // 2. Proses ANN → simpan prediksi
            $annResult = $ann->predict($payload);
            Prediction::create([
                'reading_id'        => $reading->id,
                'device_id'         => $payload['device_id'],
                'predicted_current' => $annResult['predicted_current'],
                'spike_status'      => $annResult['spike_status'],
            ]);

            // 3. Proses Fuzzy → simpan health index
            $fuzzyResult = $fuzzy->calculate($payload);
            HealthIndex::create([
                'reading_id'    => $reading->id,
                'device_id'     => $payload['device_id'],
                'health_index'  => $fuzzyResult['health_index'],
                'remaining_life'=> $fuzzyResult['remaining_life'],
                'condition'     => $fuzzyResult['condition'],
            ]);

            $this->info("Saved → Spike: {$annResult['spike_status']} | Condition: {$fuzzyResult['condition']}");

        }, 1); // QoS 1

        $mqtt->loop(true); // blocking loop
    }
}
```

Jalankan listener:

```bash
php artisan mqtt:listen
```

Untuk production, gunakan **Supervisor** agar otomatis restart:

```ini
; /etc/supervisor/conf.d/mqtt-listener.conf
[program:mqtt-listener]
command=php /var/www/laravel-trafo/artisan mqtt:listen
autostart=true
autorestart=true
stderr_logfile=/var/log/mqtt-listener.err.log
stdout_logfile=/var/log/mqtt-listener.out.log
```

---

## Step 6 — REST API Routes & Controllers

### `routes/api.php`

```php
<?php
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\PredictionController;
use App\Http\Controllers\Api\HealthController;

Route::prefix('v1')->group(function () {

    // Data sensor mentah
    Route::get('/readings',                  [ReadingController::class, 'index']);
    Route::get('/readings/latest',           [ReadingController::class, 'latest']);
    Route::get('/readings/{deviceId}',       [ReadingController::class, 'byDevice']);

    // Output ANN
    Route::get('/predictions/latest',        [PredictionController::class, 'latest']);
    Route::get('/predictions/{deviceId}',    [PredictionController::class, 'byDevice']);

    // Output Fuzzy
    Route::get('/health/latest',             [HealthController::class, 'latest']);
    Route::get('/health/{deviceId}',         [HealthController::class, 'byDevice']);

});
```

### `app/Http/Controllers/Api/ReadingController.php`

```php
<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reading;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    public function index(Request $request)
    {
        $readings = Reading::latest('measured_at')
            ->limit($request->get('limit', 50))
            ->get();

        return response()->json(['data' => $readings]);
    }

    public function latest()
    {
        $reading = Reading::latest('measured_at')->first();
        return response()->json(['data' => $reading]);
    }

    public function byDevice(string $deviceId)
    {
        $readings = Reading::where('device_id', $deviceId)
            ->latest('measured_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $readings]);
    }
}
```

### `app/Http/Controllers/Api/PredictionController.php`

```php
<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;

class PredictionController extends Controller
{
    public function latest()
    {
        $prediction = Prediction::with('reading')
            ->latest()
            ->first();

        return response()->json(['data' => $prediction]);
    }

    public function byDevice(string $deviceId)
    {
        $predictions = Prediction::where('device_id', $deviceId)
            ->with('reading')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $predictions]);
    }
}
```

### `app/Http/Controllers/Api/HealthController.php`

```php
<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthIndex;

class HealthController extends Controller
{
    public function latest()
    {
        $health = HealthIndex::with('reading')
            ->latest()
            ->first();

        return response()->json(['data' => $health]);
    }

    public function byDevice(string $deviceId)
    {
        $health = HealthIndex::where('device_id', $deviceId)
            ->with('reading')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(['data' => $health]);
    }
}
```

---

## Step 7 — Flutter: Konsumsi API

### `pubspec.yaml`

```yaml
dependencies:
  flutter:
    sdk: flutter
  http: ^1.2.0
  mqtt_client: ^10.0.0    # opsional, jika mau real-time langsung dari MQTT
```

### `lib/services/api_service.dart`

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiService {
  static const String baseUrl = 'https://your-domain.com/api/v1';

  // Ambil data sensor terbaru
  static Future<Map<String, dynamic>> getLatestReading() async {
    final response = await http.get(Uri.parse('$baseUrl/readings/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load reading');
  }

  // Ambil prediksi ANN terbaru
  static Future<Map<String, dynamic>> getLatestPrediction() async {
    final response = await http.get(Uri.parse('$baseUrl/predictions/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load prediction');
  }

  // Ambil health index terbaru
  static Future<Map<String, dynamic>> getLatestHealth() async {
    final response = await http.get(Uri.parse('$baseUrl/health/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load health index');
  }

  // Ambil histori per device
  static Future<List<dynamic>> getReadingsByDevice(String deviceId) async {
    final response = await http.get(Uri.parse('$baseUrl/readings/$deviceId'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load readings');
  }
}
```

### `lib/screens/dashboard_screen.dart` (Contoh UI)

```dart
import 'package:flutter/material.dart';
import '../services/api_service.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  Map<String, dynamic>? _reading;
  Map<String, dynamic>? _prediction;
  Map<String, dynamic>? _health;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadData();
    // Refresh setiap 5 detik
    Stream.periodic(const Duration(seconds: 5)).listen((_) => _loadData());
  }

  Future<void> _loadData() async {
    try {
      final reading    = await ApiService.getLatestReading();
      final prediction = await ApiService.getLatestPrediction();
      final health     = await ApiService.getLatestHealth();
      setState(() {
        _reading    = reading;
        _prediction = prediction;
        _health     = health;
        _loading    = false;
      });
    } catch (e) {
      setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());

    return Scaffold(
      appBar: AppBar(title: const Text('Monitoring Transformator')),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Data Sensor
            _SectionCard(title: 'Data Sensor', children: [
              _DataRow('Tegangan',     '${_reading?['voltage']} V'),
              _DataRow('Arus',         '${_reading?['current']} A'),
              _DataRow('Daya',         '${_reading?['power']} W'),
              _DataRow('Suhu',         '${_reading?['temperature']} °C'),
              _DataRow('Power Factor', '${_reading?['power_factor']}'),
            ]),

            const SizedBox(height: 16),

            // Output ANN
            _SectionCard(title: 'Prediksi ANN', children: [
              _DataRow('Prediksi Arus', '${_prediction?['predicted_current']} A'),
              _DataRow('Status Spike',  '${_prediction?['spike_status']}',
                color: _getSpikeColor(_prediction?['spike_status'])),
            ]),

            const SizedBox(height: 16),

            // Output Fuzzy
            _SectionCard(title: 'Health Index (Fuzzy)', children: [
              _DataRow('Health Index',  '${_health?['health_index']}'),
              _DataRow('Sisa Umur',     '${_health?['remaining_life']} tahun'),
              _DataRow('Kondisi',       '${_health?['condition']}',
                color: _getConditionColor(_health?['condition'])),
            ]),
          ],
        ),
      ),
    );
  }

  Color _getSpikeColor(String? status) {
    switch (status) {
      case 'CRITICAL': return Colors.red;
      case 'WARNING':  return Colors.orange;
      default:         return Colors.green;
    }
  }

  Color _getConditionColor(String? condition) {
    switch (condition) {
      case 'BURUK':    return Colors.red;
      case 'WASPADA':  return Colors.orange;
      default:         return Colors.green;
    }
  }
}

class _SectionCard extends StatelessWidget {
  final String title;
  final List<Widget> children;
  const _SectionCard({required this.title, required this.children});

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            const Divider(),
            ...children,
          ],
        ),
      ),
    );
  }
}

class _DataRow extends StatelessWidget {
  final String label;
  final String value;
  final Color? color;
  const _DataRow(this.label, this.value, {this.color});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label),
          Text(value, style: TextStyle(
            fontWeight: FontWeight.bold,
            color: color ?? Colors.black87,
          )),
        ],
      ),
    );
  }
}
```

---

## Step 8 — Contoh JSON dari ESP32

Format yang dikirim ESP32 ke topic `trafo/TRF01/data`:

```json
{
  "device_id":    "TRF01",
  "timestamp":    "2026-06-23 14:30:00",
  "voltage":      221.5,
  "current":      8.72,
  "power":        1850.4,
  "energy":       125.63,
  "frequency":    49.98,
  "power_factor": 0.94,
  "temperature":  42.6
}
```

---

## Checklist Eksekusi

```
[ ] composer require php-mqtt/laravel-client
[ ] Isi MQTT credentials di .env
[ ] php artisan make:migration ... (3 migration)
[ ] php artisan migrate
[ ] php artisan make:model Reading / Prediction / HealthIndex
[ ] Buat app/Services/AnnService.php
[ ] Buat app/Services/FuzzyService.php
[ ] php artisan make:command MqttListenerCommand
[ ] Isi logic MqttListenerCommand.php
[ ] Buat 3 API Controller (Reading, Prediction, Health)
[ ] Daftarkan routes di routes/api.php
[ ] php artisan mqtt:listen  ← test lokal
[ ] Setup Supervisor di server production
[ ] Flutter: tambah http di pubspec.yaml
[ ] Buat ApiService.dart
[ ] Buat DashboardScreen.dart
[ ] Test hit API dari Flutter
```

---

## Endpoint Summary

| Method | URL | Deskripsi |
|---|---|---|
| GET | `/api/v1/readings` | Semua data sensor |
| GET | `/api/v1/readings/latest` | Data sensor terbaru |
| GET | `/api/v1/readings/{deviceId}` | Data per trafo |
| GET | `/api/v1/predictions/latest` | Prediksi ANN terbaru |
| GET | `/api/v1/predictions/{deviceId}` | Prediksi per trafo |
| GET | `/api/v1/health/latest` | Health index terbaru |
| GET | `/api/v1/health/{deviceId}` | Health index per trafo |

---

## Catatan Penting

- **AnnService.php** — implementasi placeholder. Ganti dengan weights hasil training model ANN kamu (bisa load dari file JSON atau tabel database)
- **FuzzyService.php** — membership function sederhana. Sesuaikan dengan parameter fuzzy yang sudah kamu definisikan di penelitian
- **MQTT Listener** harus selalu running → gunakan Supervisor di production
- **EMQX Cloud free tier** mendukung hingga 1 juta koneksi/bulan, cocok untuk development & penelitian
- Flutter polling setiap 5 detik sudah cukup untuk monitoring trafo; bisa diubah ke WebSocket/SSE jika butuh lebih real-time