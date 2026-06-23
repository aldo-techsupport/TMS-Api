# ESP32 Client — Documentation

## Overview

ESP32 membaca data sensor transformator (voltage, current, power, energy, frequency, power factor, temperature) lalu mengirimkan data ke MQTT broker di VPS dalam format JSON.

---

## Koneksi MQTT

| Parameter | Value |
|---|---|
| Broker Host | `76.13.20.160` |
| Port | `1883` (TCP) |
| Username | `trafo_user` |
| Password | `trafo_pass_2026` |
| Client ID | `TRF01` (ubah per device) |
| Topic | `trafo/TRF01/data` |
| QoS | `1` (at least once) |

---

## Format JSON yang Dikirim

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

| Field | Tipe | Satuan | Keterangan |
|---|---|---|---|
| `device_id` | string | - | ID unik trafo, misal `TRF01`, `TRF02` |
| `timestamp` | string | - | Format `YYYY-MM-DD HH:MM:SS` dari NTP |
| `voltage` | float | Volt | Tegangan listrik |
| `current` | float | Ampere | Arus listrik |
| `power` | float | Watt | Daya aktif |
| `energy` | float | kWh | Energi terpakai (kumulatif) |
| `frequency` | float | Hz | Frekuensi jaringan |
| `power_factor` | float | 0-1 | Faktor daya |
| `temperature` | float | °C | Suhu transformator |

---

## Topik MQTT

```
trafo/{device_id}/data
```

| Topik | Keterangan |
|---|---|
| `trafo/TRF01/data` | Data sensor trafo 1 |
| `trafo/TRF02/data` | Data sensor trafo 2 |
| `trafo/TRF03/data` | Data sensor trafo 3 |

Laravel subscribe `trafo/+/data` (wildcard) untuk menerima semua trafo.

---

## Wiring Sensor (Contoh)

```
ESP32        Sensor
──────────────────────────
GPIO34  ←   Voltage Sensor (ZMPT101B)
GPIO35  ←   Current Sensor (SCT-013)
GPIO32  ←   DS18B20 (Temperature)
SDA     ←   I2C Power Meter (PZEM-004T)
SCL     ←   I2C Power Meter
```

> Sesuaikan dengan sensor yang kamu gunakan.

---

## Source Code ESP32 (Arduino IDE)

### Library yang Dibutuhkan

```
Sketch → Include Library → Manage Libraries:
- PubSubClient by Nick O'Leary
- ArduinoJson by Benoit Blanchon
- NTPClient by Fabrice Weinberg
- WiFi (built-in)
```

### Kode Lengkap

```cpp
#include <WiFi.h>
#include <PubSubClient.h>
#include <ArduinoJson.h>
#include <NTPClient.h>
#include <WiFiUdp.h>

// ==================== KONFIGURASI ====================
const char* WIFI_SSID     = "NAMA_WIFI";
const char* WIFI_PASSWORD = "PASSWORD_WIFI";

const char* MQTT_SERVER   = "76.13.20.160";
const int   MQTT_PORT     = 1883;
const char* MQTT_USER     = "trafo_user";
const char* MQTT_PASS     = "trafo_pass_2026";
const char* DEVICE_ID     = "TRF01";       // Ganti per device

const int   SEND_INTERVAL = 5000;           // Kirim tiap 5 detik
// ======================================================

WiFiClient espClient;
PubSubClient mqttClient(espClient);
WiFiUDP ntpUDP;
NTPClient timeClient(ntpUDP, "pool.ntp.org", 25200, 60000); // GMT+7

void setupWiFi() {
  Serial.print("Connecting to WiFi");
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println(" Connected!");
  Serial.print("IP: ");
  Serial.println(WiFi.localIP());
}

void reconnectMQTT() {
  while (!mqttClient.connected()) {
    Serial.print("Connecting to MQTT...");
    String clientId = String(DEVICE_ID) + "_" + String(random(1000, 9999));
    if (mqttClient.connect(clientId.c_str(), MQTT_USER, MQTT_PASS)) {
      Serial.println(" Connected!");
    } else {
      Serial.print(" Failed, rc=");
      Serial.print(mqttClient.state());
      Serial.println(" retrying in 5s");
      delay(5000);
    }
  }
}

float readVoltage() {
  // TODO: baca dari sensor voltage (ZMPT101B / PZEM)
  return 221.5;
}

float readCurrent() {
  // TODO: baca dari sensor current (SCT-013 / PZEM)
  return 8.72;
}

float readPower() {
  // TODO: baca dari sensor power (PZEM-004T)
  return 1850.4;
}

float readEnergy() {
  // TODO: baca dari sensor energy (PZEM-004T)
  return 125.63;
}

float readFrequency() {
  // TODO: baca dari sensor frequency (PZEM-004T)
  return 49.98;
}

float readPowerFactor() {
  // TODO: baca dari sensor power factor (PZEM-004T)
  return 0.94;
}

float readTemperature() {
  // TODO: baca dari DS18B20 / LM35 / termokopel
  return 42.6;
}

String getTimestamp() {
  timeClient.update();
  time_t epochTime = timeClient.getEpochTime();
  struct tm* ptm = gmtime((time_t*)&epochTime);
  char buffer[20];
  sprintf(buffer, "%04d-%02d-%02d %02d:%02d:%02d",
    ptm->tm_year + 1900, ptm->tm_mon + 1, ptm->tm_mday,
    ptm->tm_hour, ptm->tm_min, ptm->tm_sec);
  return String(buffer);
}

void sendSensorData() {
  StaticJsonDocument<384> doc;
  doc["device_id"]    = DEVICE_ID;
  doc["timestamp"]    = getTimestamp();
  doc["voltage"]      = readVoltage();
  doc["current"]      = readCurrent();
  doc["power"]        = readPower();
  doc["energy"]       = readEnergy();
  doc["frequency"]    = readFrequency();
  doc["power_factor"] = readPowerFactor();
  doc["temperature"]  = readTemperature();

  char buffer[384];
  serializeJson(doc, buffer);

  String topic = "trafo/" + String(DEVICE_ID) + "/data";
  if (mqttClient.publish(topic.c_str(), buffer)) {
    Serial.println("Published: " + String(buffer));
  } else {
    Serial.println("Publish failed!");
  }
}

void setup() {
  Serial.begin(115200);
  setupWiFi();
  timeClient.begin();
  mqttClient.setServer(MQTT_SERVER, MQTT_PORT);
  randomSeed(micros());
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    setupWiFi();
  }
  if (!mqttClient.connected()) {
    reconnectMQTT();
  }
  mqttClient.loop();

  sendSensorData();
  delay(SEND_INTERVAL);
}
```

---

## Cara Upload ke ESP32

1. Buka Arduino IDE
2. Pilih board: **ESP32 Dev Module**
3. Install library: `PubSubClient`, `ArduinoJson`, `NTPClient`
4. Ganti `WIFI_SSID` dan `WIFI_PASSWORD` dengan jaringan kamu
5. Ganti `DEVICE_ID` sesuai ID trafo (misal `TRF01`)
6. Isi fungsi `readVoltage()`, `readCurrent()`, dll sesuai sensor kamu
7. Upload ke ESP32
8. Buka Serial Monitor (115200 baud) untuk cek output

---

## Contoh Output Serial Monitor

```
Connecting to WiFi... Connected!
IP: 192.168.1.100
Connecting to MQTT... Connected!
Published: {"device_id":"TRF01","timestamp":"2026-06-23 21:30:00","voltage":221.5,"current":8.72,"power":1850.4,"energy":125.63,"frequency":49.98,"power_factor":0.94,"temperature":42.6}
Published: {"device_id":"TRF01","timestamp":"2026-06-23 21:30:05","voltage":221.3,"current":8.75,"power":1852.1,"energy":125.64,"frequency":49.97,"power_factor":0.94,"temperature":42.8}
```

---

## Verifikasi di Laravel

Setelah ESP32 mengirim data, cek di Laravel:

```bash
# Jalankan MQTT listener
php artisan mqtt:listen

# Output:
# MQTT Listener started...
# Received on [trafo/TRF01/data]: {"device_id":"TRF01",...}
# Saved → Spike: NORMAL | Condition: BAIK
```

Cek data di database:

```bash
php artisan tinker
>>> App\Models\Reading::latest()->first();
```

Cek via API:

```bash
curl http://localhost:8000/api/v1/readings/latest
curl http://localhost:8000/api/v1/predictions/latest
curl http://localhost:8000/api/v1/health/latest
```

---

## Troubleshooting

| Masalah | Solusi |
|---|---|
| WiFi tidak connect | Cek SSID & password, pastikan 2.4GHz (ESP32 tidak support 5GHz) |
| MQTT connect failed rc=-2 | Broker tidak reachable, cek IP & port |
| MQTT connect failed rc=-4 | Username/password salah |
| MQTT connect failed rc=-5 | TLS/SSL mismatch, pastikan pakai port 1883 (bukan 8883) |
| Data tidak masuk database | Cek `php artisan mqtt:listen` running |
| Timestamp salah | Cek timezone di NTPClient offset (25200 = GMT+7) |

---

## Multi-Device Setup

Untuk beberapa trafo, ganti `DEVICE_ID` di masing-masing ESP32:

| ESP32 | DEVICE_ID | Topik |
|---|---|---|
| ESP32 #1 | `TRF01` | `trafo/TRF01/data` |
| ESP32 #2 | `TRF02` | `trafo/TRF02/data` |
| ESP32 #3 | `TRF03` | `trafo/TRF03/data` |

Laravel otomatis menerima semua karena subscribe `trafo/+/data`.
