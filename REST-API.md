# REST API Documentation — Flutter Android Client

## Base URL

```
https://api-tms.digitaltekno.cloud/
```


---

## Endpoint List

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET | `/readings` | Semua data sensor (default 50) |
| GET | `/readings/latest` | Data sensor terbaru |
| GET | `/readings/{deviceId}` | Data sensor per trafo |
| GET | `/predictions/latest` | Prediksi ANN terbaru |
| GET | `/predictions/{deviceId}` | Prediksi ANN per trafo |
| GET | `/health/latest` | Health index terbaru |
| GET | `/health/{deviceId}` | Health index per trafo |

---

## Response Format

Semua response dalam format JSON:

```json
{
  "data": { ... }      // single object
  "data": [ ... ]      // array of objects
}
```

---

## 1. GET `/readings`

Ambil daftar data sensor.

**Query Parameters:**

| Param | Type | Default | Keterangan |
|---|---|---|---|
| `limit` | int | 50 | Jumlah data yang diambil |

**Request:**
```
GET /api/v1/readings?limit=10
```

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "device_id": "TRF01",
      "measured_at": "2026-06-23T14:30:00.000000Z",
      "voltage": 221.5,
      "current": 8.72,
      "power": 1850.4,
      "energy": 125.63,
      "frequency": 49.98,
      "power_factor": 0.94,
      "temperature": 42.6,
      "created_at": "2026-06-23T14:30:01.000000Z",
      "updated_at": "2026-06-23T14:30:01.000000Z"
    }
  ]
}
```

---

## 2. GET `/readings/latest`

Ambil data sensor terbaru (1 data).

**Request:**
```
GET /api/v1/readings/latest
```

**Response:**
```json
{
  "data": {
    "id": 42,
    "device_id": "TRF01",
    "measured_at": "2026-06-23T14:30:00.000000Z",
    "voltage": 221.5,
    "current": 8.72,
    "power": 1850.4,
    "energy": 125.63,
    "frequency": 49.98,
    "power_factor": 0.94,
    "temperature": 42.6,
    "created_at": "2026-06-23T14:30:01.000000Z",
    "updated_at": "2026-06-23T14:30:01.000000Z"
  }
}
```

---

## 3. GET `/readings/{deviceId}`

Ambil data sensor berdasarkan device ID.

**Request:**
```
GET /api/v1/readings/TRF01
```

**Response:**
```json
{
  "data": [
    {
      "id": 42,
      "device_id": "TRF01",
      "measured_at": "2026-06-23T14:30:00.000000Z",
      "voltage": 221.5,
      "current": 8.72,
      "power": 1850.4,
      "energy": 125.63,
      "frequency": 49.98,
      "power_factor": 0.94,
      "temperature": 42.6,
      "created_at": "2026-06-23T14:30:01.000000Z",
      "updated_at": "2026-06-23T14:30:01.000000Z"
    }
  ]
}
```

---

## 4. GET `/predictions/latest`

Ambil prediksi ANN terbaru.

**Request:**
```
GET /api/v1/predictions/latest
```

**Response:**
```json
{
  "data": {
    "id": 42,
    "reading_id": 42,
    "device_id": "TRF01",
    "predicted_current": 9.58,
    "spike_status": "NORMAL",
    "created_at": "2026-06-23T14:30:01.000000Z",
    "updated_at": "2026-06-23T14:30:01.000000Z",
    "reading": {
      "id": 42,
      "device_id": "TRF01",
      "measured_at": "2026-06-23T14:30:00.000000Z",
      "voltage": 221.5,
      "current": 8.72,
      "power": 1850.4,
      "energy": 125.63,
      "frequency": 49.98,
      "power_factor": 0.94,
      "temperature": 42.6
    }
  }
}
```

**`spike_status` values:**

| Value | Keterangan | Warna |
|---|---|---|
| `NORMAL` | Arus dalam batas aman | Hijau |
| `WARNING` | Arus naik 15-30% | Oranye |
| `CRITICAL` | Arus naik >30% | Merah |

---

## 5. GET `/predictions/{deviceId}`

Ambil prediksi ANN berdasarkan device ID.

**Request:**
```
GET /api/v1/predictions/TRF01
```

**Response:**
```json
{
  "data": [
    {
      "id": 42,
      "reading_id": 42,
      "device_id": "TRF01",
      "predicted_current": 9.58,
      "spike_status": "NORMAL",
      "created_at": "2026-06-23T14:30:01.000000Z",
      "updated_at": "2026-06-23T14:30:01.000000Z",
      "reading": { ... }
    }
  ]
}
```

---

## 6. GET `/health/latest`

Ambil health index terbaru.

**Request:**
```
GET /api/v1/health/latest
```

**Response:**
```json
{
  "data": {
    "id": 42,
    "reading_id": 42,
    "device_id": "TRF01",
    "health_index": 85.5,
    "remaining_life": 8.6,
    "condition": "BAIK",
    "created_at": "2026-06-23T14:30:01.000000Z",
    "updated_at": "2026-06-23T14:30:01.000000Z",
    "reading": {
      "id": 42,
      "device_id": "TRF01",
      "measured_at": "2026-06-23T14:30:00.000000Z",
      "voltage": 221.5,
      "current": 8.72,
      "power": 1850.4,
      "energy": 125.63,
      "frequency": 49.98,
      "power_factor": 0.94,
      "temperature": 42.6
    }
  }
}
```

**`condition` values:**

| Value | Keterangan | Warna |
|---|---|---|
| `BAIK` | Kondisi sehat (index ≥70) | Hijau |
| `WASPADA` | Perlu perhatian (index 40-69) | Oranye |
| `BURUK` | Perlu perbaikan (index <40) | Merah |

---

## 7. GET `/health/{deviceId}`

Ambil health index berdasarkan device ID.

**Request:**
```
GET /api/v1/health/TRF01
```

**Response:**
```json
{
  "data": [
    {
      "id": 42,
      "reading_id": 42,
      "device_id": "TRF01",
      "health_index": 85.5,
      "remaining_life": 8.6,
      "condition": "BAIK",
      "created_at": "2026-06-23T14:30:01.000000Z",
      "updated_at": "2026-06-23T14:30:01.000000Z",
      "reading": { ... }
    }
  ]
}
```

---

## Flutter Integration

### 1. Tambah dependency di `pubspec.yaml`

```yaml
dependencies:
  flutter:
    sdk: flutter
  http: ^1.2.0
```

```bash
flutter pub get
```

### 2. API Service (`lib/services/api_service.dart`)

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiService {
  static const String baseUrl = 'https://api-tms.digitaltekno.cloud/api/v1';

  static Future<Map<String, dynamic>> getLatestReading() async {
    final response = await http.get(Uri.parse('$baseUrl/readings/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load reading');
  }

  static Future<Map<String, dynamic>> getLatestPrediction() async {
    final response = await http.get(Uri.parse('$baseUrl/predictions/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load prediction');
  }

  static Future<Map<String, dynamic>> getLatestHealth() async {
    final response = await http.get(Uri.parse('$baseUrl/health/latest'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load health index');
  }

  static Future<List<dynamic>> getReadingsByDevice(String deviceId) async {
    final response = await http.get(Uri.parse('$baseUrl/readings/$deviceId'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load readings');
  }

  static Future<List<dynamic>> getPredictionsByDevice(String deviceId) async {
    final response = await http.get(Uri.parse('$baseUrl/predictions/$deviceId'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load predictions');
  }

  static Future<List<dynamic>> getHealthByDevice(String deviceId) async {
    final response = await http.get(Uri.parse('$baseUrl/health/$deviceId'));
    if (response.statusCode == 200) {
      return jsonDecode(response.body)['data'];
    }
    throw Exception('Failed to load health indexes');
  }
}
```

### 3. Model Classes (`lib/models/`)

**`lib/models/reading.dart`**
```dart
class Reading {
  final int id;
  final String deviceId;
  final String measuredAt;
  final double voltage;
  final double current;
  final double power;
  final double energy;
  final double frequency;
  final double powerFactor;
  final double temperature;

  Reading({
    required this.id,
    required this.deviceId,
    required this.measuredAt,
    required this.voltage,
    required this.current,
    required this.power,
    required this.energy,
    required this.frequency,
    required this.powerFactor,
    required this.temperature,
  });

  factory Reading.fromJson(Map<String, dynamic> json) {
    return Reading(
      id: json['id'],
      deviceId: json['device_id'],
      measuredAt: json['measured_at'],
      voltage: (json['voltage'] as num).toDouble(),
      current: (json['current'] as num).toDouble(),
      power: (json['power'] as num).toDouble(),
      energy: (json['energy'] as num).toDouble(),
      frequency: (json['frequency'] as num).toDouble(),
      powerFactor: (json['power_factor'] as num).toDouble(),
      temperature: (json['temperature'] as num).toDouble(),
    );
  }
}
```

**`lib/models/prediction.dart`**
```dart
class Prediction {
  final int id;
  final int readingId;
  final String deviceId;
  final double predictedCurrent;
  final String spikeStatus;

  Prediction({
    required this.id,
    required this.readingId,
    required this.deviceId,
    required this.predictedCurrent,
    required this.spikeStatus,
  });

  factory Prediction.fromJson(Map<String, dynamic> json) {
    return Prediction(
      id: json['id'],
      readingId: json['reading_id'],
      deviceId: json['device_id'],
      predictedCurrent: (json['predicted_current'] as num).toDouble(),
      spikeStatus: json['spike_status'],
    );
  }
}
```

**`lib/models/health_index.dart`**
```dart
class HealthIndex {
  final int id;
  final int readingId;
  final String deviceId;
  final double healthIndex;
  final double remainingLife;
  final String condition;

  HealthIndex({
    required this.id,
    required this.readingId,
    required this.deviceId,
    required this.healthIndex,
    required this.remainingLife,
    required this.condition,
  });

  factory HealthIndex.fromJson(Map<String, dynamic> json) {
    return HealthIndex(
      id: json['id'],
      readingId: json['reading_id'],
      deviceId: json['device_id'],
      healthIndex: (json['health_index'] as num).toDouble(),
      remainingLife: (json['remaining_life'] as num).toDouble(),
      condition: json['condition'],
    );
  }
}
```

### 4. Dashboard Screen (`lib/screens/dashboard_screen.dart`)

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
      body: RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            _SectionCard(title: 'Data Sensor', children: [
              _DataRow('Device',       '${_reading?['device_id']}'),
              _DataRow('Tegangan',     '${_reading?['voltage']} V'),
              _DataRow('Arus',         '${_reading?['current']} A'),
              _DataRow('Daya',         '${_reading?['power']} W'),
              _DataRow('Energi',       '${_reading?['energy']} kWh'),
              _DataRow('Frekuensi',    '${_reading?['frequency']} Hz'),
              _DataRow('Power Factor', '${_reading?['power_factor']}'),
              _DataRow('Suhu',         '${_reading?['temperature']} °C'),
              _DataRow('Waktu',        '${_reading?['measured_at']}'),
            ]),
            const SizedBox(height: 16),
            _SectionCard(title: 'Prediksi ANN', children: [
              _DataRow('Prediksi Arus', '${_prediction?['predicted_current']} A'),
              _DataRow('Status Spike',  '${_prediction?['spike_status']}',
                color: _getSpikeColor(_prediction?['spike_status'])),
            ]),
            const SizedBox(height: 16),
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
      elevation: 2,
      child: Padding(
        padding: const EdgeInsets.all(16),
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
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 14)),
          Text(value, style: TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 14,
            color: color ?? Colors.black87,
          )),
        ],
      ),
    );
  }
}
```

### 5. History Screen (`lib/screens/history_screen.dart`)

```dart
import 'package:flutter/material.dart';
import '../services/api_service.dart';

class HistoryScreen extends StatefulWidget {
  final String deviceId;
  const HistoryScreen({super.key, required this.deviceId});

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  List<dynamic> _readings = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadHistory();
  }

  Future<void> _loadHistory() async {
    try {
      final readings = await ApiService.getReadingsByDevice(widget.deviceId);
      setState(() {
        _readings = readings;
        _loading = false;
      });
    } catch (e) {
      setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());

    return Scaffold(
      appBar: AppBar(title: Text('Histori ${widget.deviceId}')),
      body: RefreshIndicator(
        onRefresh: _loadHistory,
        child: ListView.builder(
          itemCount: _readings.length,
          itemBuilder: (context, index) {
            final r = _readings[index];
            return Card(
              margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              child: ListTile(
                title: Text('${r['voltage']}V / ${r['current']}A / ${r['power']}W'),
                subtitle: Text('${r['measured_at']}'),
                trailing: Text('${r['temperature']}°C'),
              ),
            );
          },
        ),
      ),
    );
  }
}
```

### 6. Android Network Config

Tambahkan di `android/app/src/main/AndroidManifest.xml` (di dalam `<application>`):

```xml
<application
    android:usesCleartextTraffic="true"
    ...>
```

> Diperlukan karena API pakai HTTP (bukan HTTPS).

---

## Testing dengan curl

```bash
# Semua readings
curl https://api-tms.digitaltekno.cloud/api/v1/readings

# Reading terbaru
curl https://api-tms.digitaltekno.cloud/api/v1/readings/latest

# Reading per device
curl https://api-tms.digitaltekno.cloud/api/v1/readings/TRF01

# Prediksi terbaru
curl https://api-tms.digitaltekno.cloud/api/v1/predictions/latest

# Prediksi per device
curl https://api-tms.digitaltekno.cloud/api/v1/predictions/TRF01

# Health terbaru
curl https://api-tms.digitaltekno.cloud/api/v1/health/latest

# Health per device
curl https://api-tms.digitaltekno.cloud/api/v1/health/TRF01
```

---

## Troubleshooting

| Masalah | Solusi |
|---|---|
| Connection refused | Cek Laravel server running di port 8000 |
| Cleartext traffic error | Tambah `usesCleartextTraffic="true"` di AndroidManifest |
| Data null | MQTT listener belum jalan, jalankan `php artisan mqtt:listen` |
| CORS error | Tambahkan CORS middleware di Laravel jika akses dari web |
