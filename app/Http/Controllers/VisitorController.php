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

        if (str_contains($ua, 'iPad') || (str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile'))) {
            $deviceType = 'tablet';
        } elseif (str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone') || str_contains($ua, 'Android')) {
            $deviceType = 'mobile';
        }

        return [
            'browser'     => $browser,
            'os'          => $os,
            'device_type' => $deviceType,
        ];
    }
}
