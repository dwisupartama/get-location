# Visitor Tracking — Design Spec

**Date:** 2026-06-13  
**Project:** get-location (Laravel 12)

---

## Overview

Saat user membuka halaman utama (`/`), aplikasi secara diam-diam mengumpulkan data visitor (lokasi GPS, IP, browser info, dll) dan menyimpannya ke database. Tidak ada UI khusus yang ditampilkan ke user — tracking berjalan di background.

---

## Architecture

**Flow:**

```
User buka GET /
    → welcome.blade.php tampil
    → JS dijalankan di browser
        → Kumpulkan browser metadata (user-agent, language, timezone, screen, referrer)
        → Minta izin Browser Geolocation API
            → Berhasil: sertakan lat/lng/accuracy
            → Gagal/tolak: kirim tanpa koordinat
        → POST /track dengan semua data
    → VisitorController@store
        → Ambil IP dari request server-side
        → Gabungkan dengan data dari JS
        → Simpan ke visitor_logs
        → Return 204 No Content
```

---

## Database

**Tabel: `visitor_logs`**

| Kolom | Tipe | Nullable | Keterangan |
|---|---|---|---|
| `id` | bigint, PK | No | Auto increment |
| `ip_address` | varchar(45) | No | Dari server (`$request->ip()`) |
| `latitude` | decimal(10,7) | Yes | Dari Browser Geolocation API |
| `longitude` | decimal(10,7) | Yes | Dari Browser Geolocation API |
| `accuracy` | float | Yes | Akurasi GPS dalam meter |
| `geolocation_status` | varchar(20) | No | `granted`, `denied`, atau `unavailable` |
| `user_agent` | text | Yes | Header HTTP User-Agent |
| `browser` | varchar(100) | Yes | Parsed dari user-agent |
| `os` | varchar(100) | Yes | Parsed dari user-agent |
| `device_type` | varchar(20) | Yes | `mobile`, `tablet`, `desktop` |
| `language` | varchar(20) | Yes | `navigator.language` |
| `timezone` | varchar(100) | Yes | `Intl.DateTimeFormat().resolvedOptions().timeZone` |
| `screen_width` | smallint | Yes | `screen.width` |
| `screen_height` | smallint | Yes | `screen.height` |
| `referrer` | text | Yes | `document.referrer` |
| `created_at` | timestamp | No | Waktu kunjungan |
| `updated_at` | timestamp | No | — |

---

## Components

### 1. Migration
`database/migrations/xxxx_create_visitor_logs_table.php`

Membuat tabel `visitor_logs` sesuai skema di atas.

### 2. Model
`app/Models/VisitorLog.php`

Eloquent model dengan `$fillable` untuk semua kolom. Tidak ada relasi.

### 3. Controller
`app/Http/Controllers/VisitorController.php`

Method `store(Request $request)`:
- Validasi input (semua optional kecuali `geolocation_status`)
- Ambil IP via `$request->ip()` (override dari JS tidak diizinkan)
- Parse `user_agent` untuk deteksi browser, OS, device type menggunakan string matching sederhana
- Simpan `VisitorLog` baru
- Return `response()->noContent()` (HTTP 204)

### 4. Route
`routes/web.php`

```php
Route::post('/track', [VisitorController::class, 'store'])->name('track');
```

### 5. Frontend JS (di welcome.blade.php)
- Setelah halaman load, kumpulkan browser metadata
- Kirim POST ke `/track` dengan `fetch()` + CSRF token
- Minta geolocation:
  - Berhasil → tambahkan lat/lng/accuracy ke payload, set `geolocation_status: 'granted'`
  - Ditolak → set `geolocation_status: 'denied'`, kirim tanpa koordinat
  - Tidak tersedia → set `geolocation_status: 'unavailable'`, kirim tanpa koordinat
- Gunakan `navigator.sendBeacon` sebagai fallback jika `fetch` gagal

---

## Error Handling

| Skenario | Penanganan |
|---|---|
| User tolak izin GPS | Tetap simpan dengan `geolocation_status: 'denied'`, lat/lng null |
| Browser tidak support Geolocation | `geolocation_status: 'unavailable'` |
| POST `/track` gagal (network) | Silent — tidak ada notifikasi ke user |
| IP tidak terdeteksi | Gunakan string `'unknown'` |

---

## Security

- IP diambil dari server-side (`$request->ip()`), tidak dari input JS — tidak bisa dimanipulasi client
- CSRF token wajib untuk POST `/track`
- Semua input dari JS divalidasi dan di-sanitize di controller
- Tidak ada data sensitif yang dikembalikan ke client (204 No Content)

---

## Out of Scope

- Admin dashboard / halaman untuk melihat data
- Reverse geocoding (koordinat → nama kota)
- Notifikasi real-time
- Rate limiting per IP
