# Visitor Tracking Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Saat halaman utama diakses, tangkap lokasi GPS (via Browser Geolocation API), IP address, dan browser metadata, lalu simpan ke database secara diam-diam.

**Architecture:** JS di halaman welcome mengumpulkan data browser + meminta izin geolocation, kemudian POST ke `/track`. Laravel controller mengambil IP dari server-side, menggabungkan dengan data JS, dan menyimpan ke tabel `visitor_logs`. Jika geolocation gagal/ditolak, data tetap disimpan dengan lat/lng null.

**Tech Stack:** Laravel 12, PHP 8.2, SQLite, Blade, Vanilla JS (fetch API), PHPUnit

---

## File Map

| File | Action | Tanggung Jawab |
|---|---|---|
| `database/migrations/xxxx_create_visitor_logs_table.php` | Create | Skema tabel visitor_logs |
| `app/Models/VisitorLog.php` | Create | Eloquent model dengan $fillable |
| `app/Http/Controllers/VisitorController.php` | Create | Validasi input, parse UA, simpan ke DB |
| `routes/web.php` | Modify | Tambah `POST /track` |
| `resources/views/welcome.blade.php` | Modify | Tambah CSRF meta tag + tracking JS |
| `tests/Feature/VisitorTrackingTest.php` | Create | Feature tests untuk endpoint /track |

---

## Task 1: Migration — Buat tabel visitor_logs

**Files:**
- Create: `database/migrations/2026_06_13_000000_create_visitor_logs_table.php`
- Test: `tests/Feature/VisitorTrackingTest.php`

- [ ] **Step 1: Buat file test**

Buat `tests/Feature/VisitorTrackingTest.php`:

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_logs_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('visitor_logs'));
    }

    public function test_visitor_logs_table_has_required_columns(): void
    {
        $columns = [
            'id', 'ip_address', 'latitude', 'longitude', 'accuracy',
            'geolocation_status', 'user_agent', 'browser', 'os', 'device_type',
            'language', 'timezone', 'screen_width', 'screen_height',
            'referrer', 'created_at', 'updated_at',
        ];

        foreach ($columns as $column) {
            $this->assertTrue(
                Schema::hasColumn('visitor_logs', $column),
                "Column '{$column}' not found in visitor_logs"
            );
        }
    }
}
```

- [ ] **Step 2: Jalankan test — pastikan GAGAL**

```bash
cd /Users/dwisupartama/Project/get-location
php artisan test --filter=VisitorTrackingTest
```

Expected output: `FAILED` — `visitor_logs table not found`

- [ ] **Step 3: Buat migration**

Buat `database/migrations/2026_06_13_000000_create_visitor_logs_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_logs', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->float('accuracy')->nullable();
            $table->string('geolocation_status', 20)->default('unavailable');
            $table->text('user_agent')->nullable();
            $table->string('browser', 100)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('language', 20)->nullable();
            $table->string('timezone', 100)->nullable();
            $table->smallInteger('screen_width')->nullable();
            $table->smallInteger('screen_height')->nullable();
            $table->text('referrer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_logs');
    }
};
```

- [ ] **Step 4: Jalankan test — pastikan LULUS**

```bash
php artisan test --filter=VisitorTrackingTest
```

Expected output: `2 tests, 2 assertions` — PASSED

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_06_13_000000_create_visitor_logs_table.php tests/Feature/VisitorTrackingTest.php
git commit -m "feat: add visitor_logs migration and schema tests"
```

---

## Task 2: Model VisitorLog

**Files:**
- Create: `app/Models/VisitorLog.php`
- Modify: `tests/Feature/VisitorTrackingTest.php`

- [ ] **Step 1: Tambah test untuk model**

Tambahkan method ini ke `tests/Feature/VisitorTrackingTest.php`:

```php
public function test_visitor_log_can_be_created_with_full_data(): void
{
    $log = \App\Models\VisitorLog::create([
        'ip_address' => '127.0.0.1',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'accuracy' => 25.5,
        'geolocation_status' => 'granted',
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0',
        'browser' => 'Chrome',
        'os' => 'Windows',
        'device_type' => 'desktop',
        'language' => 'id-ID',
        'timezone' => 'Asia/Jakarta',
        'screen_width' => 1920,
        'screen_height' => 1080,
        'referrer' => null,
    ]);

    $this->assertDatabaseHas('visitor_logs', [
        'ip_address' => '127.0.0.1',
        'geolocation_status' => 'granted',
        'latitude' => -6.2088,
    ]);
}

public function test_visitor_log_can_be_created_with_ip_only(): void
{
    $log = \App\Models\VisitorLog::create([
        'ip_address' => '203.0.113.42',
        'geolocation_status' => 'denied',
    ]);

    $this->assertDatabaseHas('visitor_logs', [
        'ip_address' => '203.0.113.42',
        'latitude' => null,
        'longitude' => null,
    ]);
}
```

- [ ] **Step 2: Jalankan test — pastikan GAGAL**

```bash
php artisan test --filter=VisitorTrackingTest
```

Expected output: `FAILED` — `Class App\Models\VisitorLog not found`

- [ ] **Step 3: Buat model**

Buat `app/Models/VisitorLog.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorLog extends Model
{
    protected $fillable = [
        'ip_address',
        'latitude',
        'longitude',
        'accuracy',
        'geolocation_status',
        'user_agent',
        'browser',
        'os',
        'device_type',
        'language',
        'timezone',
        'screen_width',
        'screen_height',
        'referrer',
    ];
}
```

- [ ] **Step 4: Jalankan test — pastikan LULUS**

```bash
php artisan test --filter=VisitorTrackingTest
```

Expected output: `4 tests, 6 assertions` — PASSED

- [ ] **Step 5: Commit**

```bash
git add app/Models/VisitorLog.php tests/Feature/VisitorTrackingTest.php
git commit -m "feat: add VisitorLog model"
```

---

## Task 3: Controller dan Route

**Files:**
- Create: `app/Http/Controllers/VisitorController.php`
- Modify: `routes/web.php`
- Modify: `tests/Feature/VisitorTrackingTest.php`

- [ ] **Step 1: Tambah feature tests untuk endpoint**

Tambahkan method-method ini ke `tests/Feature/VisitorTrackingTest.php`:

```php
public function test_post_track_returns_204(): void
{
    $response = $this->postJson('/track', [
        'geolocation_status' => 'unavailable',
    ]);

    $response->assertNoContent();
}

public function test_post_track_stores_full_data_when_geolocation_granted(): void
{
    $response = $this->postJson('/track', [
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'accuracy' => 25.5,
        'geolocation_status' => 'granted',
        'language' => 'id-ID',
        'timezone' => 'Asia/Jakarta',
        'screen_width' => 1920,
        'screen_height' => 1080,
        'referrer' => 'https://google.com',
    ]);

    $response->assertNoContent();
    $this->assertDatabaseHas('visitor_logs', [
        'geolocation_status' => 'granted',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'language' => 'id-ID',
        'timezone' => 'Asia/Jakarta',
    ]);
}

public function test_post_track_stores_partial_data_when_geolocation_denied(): void
{
    $response = $this->postJson('/track', [
        'geolocation_status' => 'denied',
        'language' => 'en-US',
        'timezone' => 'America/New_York',
    ]);

    $response->assertNoContent();
    $this->assertDatabaseHas('visitor_logs', [
        'geolocation_status' => 'denied',
        'language' => 'en-US',
    ]);
    $this->assertDatabaseMissing('visitor_logs', [
        'latitude' => -6.2088,
    ]);
}

public function test_post_track_rejects_invalid_geolocation_status(): void
{
    $response = $this->postJson('/track', [
        'geolocation_status' => 'hacked',
    ]);

    $response->assertUnprocessable();
}

public function test_post_track_rejects_latitude_out_of_range(): void
{
    $response = $this->postJson('/track', [
        'latitude' => 999,
        'longitude' => 106.8456,
        'geolocation_status' => 'granted',
    ]);

    $response->assertUnprocessable();
}

public function test_post_track_ip_is_taken_from_server_not_client(): void
{
    $response = $this->postJson('/track', [
        'geolocation_status' => 'unavailable',
        'ip_address' => '1.2.3.4', // should be ignored
    ]);

    $response->assertNoContent();
    $this->assertDatabaseMissing('visitor_logs', ['ip_address' => '1.2.3.4']);
}

public function test_post_track_detects_browser_from_user_agent(): void
{
    $response = $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ])->postJson('/track', [
        'geolocation_status' => 'unavailable',
    ]);

    $response->assertNoContent();
    $this->assertDatabaseHas('visitor_logs', [
        'browser' => 'Chrome',
        'os' => 'Windows',
        'device_type' => 'desktop',
    ]);
}
```

- [ ] **Step 2: Jalankan test — pastikan GAGAL**

```bash
php artisan test --filter=VisitorTrackingTest
```

Expected output: `FAILED` — `404 Not Found` untuk `/track`

- [ ] **Step 3: Buat controller**

Buat `app/Http/Controllers/VisitorController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\VisitorLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisitorController extends Controller
{
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'latitude'           => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'          => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy'           => ['nullable', 'numeric', 'min:0'],
            'geolocation_status' => ['required', 'in:granted,denied,unavailable'],
            'language'           => ['nullable', 'string', 'max:20'],
            'timezone'           => ['nullable', 'string', 'max:100'],
            'screen_width'       => ['nullable', 'integer', 'min:0', 'max:32767'],
            'screen_height'      => ['nullable', 'integer', 'min:0', 'max:32767'],
            'referrer'           => ['nullable', 'string', 'max:2048'],
        ]);

        $userAgent = $request->userAgent() ?? '';
        $parsed    = $this->parseUserAgent($userAgent);

        VisitorLog::create([
            'ip_address'         => $request->ip() ?? 'unknown',
            'latitude'           => $validated['latitude'] ?? null,
            'longitude'          => $validated['longitude'] ?? null,
            'accuracy'           => $validated['accuracy'] ?? null,
            'geolocation_status' => $validated['geolocation_status'],
            'user_agent'         => $userAgent ?: null,
            'browser'            => $parsed['browser'],
            'os'                 => $parsed['os'],
            'device_type'        => $parsed['device_type'],
            'language'           => $validated['language'] ?? null,
            'timezone'           => $validated['timezone'] ?? null,
            'screen_width'       => $validated['screen_width'] ?? null,
            'screen_height'      => $validated['screen_height'] ?? null,
            'referrer'           => $validated['referrer'] ?? null,
        ]);

        return response()->noContent();
    }

    private function parseUserAgent(string $ua): array
    {
        $browser    = 'Unknown';
        $os         = 'Unknown';
        $deviceType = 'desktop';

        if (str_contains($ua, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
            $browser = 'Opera';
        } elseif (str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome')) {
            $browser = 'Safari';
        }

        if (str_contains($ua, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $os = 'iOS';
        } elseif (str_contains($ua, 'Mac OS X')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }

        if (str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone') || (str_contains($ua, 'Android') && ! str_contains($ua, 'Tablet'))) {
            $deviceType = 'mobile';
        } elseif (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) {
            $deviceType = 'tablet';
        }

        return [
            'browser'     => $browser,
            'os'          => $os,
            'device_type' => $deviceType,
        ];
    }
}
```

- [ ] **Step 4: Tambah route ke routes/web.php**

Tambahkan baris berikut ke `routes/web.php` (setelah `use Illuminate\Support\Facades\Route;`):

```php
use App\Http\Controllers\VisitorController;

Route::post('/track', [VisitorController::class, 'store'])->name('track');
```

- [ ] **Step 5: Jalankan test — pastikan LULUS**

```bash
php artisan test --filter=VisitorTrackingTest
```

Expected output: `11 tests, 18+ assertions` — PASSED

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/VisitorController.php routes/web.php tests/Feature/VisitorTrackingTest.php
git commit -m "feat: add VisitorController with UA parsing and POST /track route"
```

---

## Task 4: Frontend — Tracking JS di welcome.blade.php

**Files:**
- Modify: `resources/views/welcome.blade.php`

- [ ] **Step 1: Tambah CSRF meta tag di `<head>` welcome.blade.php**

Cari baris `<meta name="viewport" ...>` di `resources/views/welcome.blade.php` dan tambahkan di bawahnya:

```html
<meta name="csrf-token" content="{{ csrf_token() }}">
```

- [ ] **Step 2: Tambah tracking script sebelum `</body>`**

Tambahkan script berikut sebelum tag `</body>` di `resources/views/welcome.blade.php`:

```html
<script>
(function () {
    'use strict';

    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).getAttribute('content') || '';

    var payload = {
        geolocation_status: 'unavailable',
        language: navigator.language || null,
        timezone: (typeof Intl !== 'undefined' && Intl.DateTimeFormat)
            ? Intl.DateTimeFormat().resolvedOptions().timeZone
            : null,
        screen_width: screen.width || null,
        screen_height: screen.height || null,
        referrer: document.referrer || null,
    };

    function sendTrack(data) {
        fetch('/track', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(data),
            keepalive: true,
        }).catch(function () {});
    }

    if (!navigator.geolocation) {
        sendTrack(payload);
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function (pos) {
            payload.geolocation_status = 'granted';
            payload.latitude  = pos.coords.latitude;
            payload.longitude = pos.coords.longitude;
            payload.accuracy  = pos.coords.accuracy;
            sendTrack(payload);
        },
        function () {
            payload.geolocation_status = 'denied';
            sendTrack(payload);
        },
        { timeout: 10000, maximumAge: 0 }
    );
}());
</script>
```

- [ ] **Step 3: Jalankan semua test untuk memastikan tidak ada regresi**

```bash
php artisan test
```

Expected output: semua test PASSED

- [ ] **Step 4: Commit**

```bash
git add resources/views/welcome.blade.php
git commit -m "feat: add silent visitor tracking JS to welcome page"
```

---

## Task 5: Verifikasi Manual

- [ ] **Step 1: Jalankan server**

```bash
php artisan serve
```

- [ ] **Step 2: Buka browser ke `http://localhost:8000`**

Browser akan meminta izin lokasi. Izinkan atau tolak.

- [ ] **Step 3: Cek database**

```bash
php artisan tinker --execute="App\Models\VisitorLog::latest()->first()->toArray()"
```

Expected: record tersimpan dengan data lengkap (atau tanpa lat/lng jika ditolak).

- [ ] **Step 4: Test skenario tolak izin**

Buka incognito/private browser, tolak izin lokasi, cek database lagi — record baru harus tersimpan dengan `geolocation_status = 'denied'` dan `latitude = null`.
