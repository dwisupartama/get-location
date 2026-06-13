<?php

namespace Tests\Feature;

use App\Models\VisitorLog;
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

    public function test_visitor_log_can_be_created_with_full_data(): void
    {
        VisitorLog::create([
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
        VisitorLog::create([
            'ip_address' => '203.0.113.42',
            'geolocation_status' => 'denied',
        ]);

        $this->assertDatabaseHas('visitor_logs', [
            'ip_address' => '203.0.113.42',
            'latitude' => null,
            'longitude' => null,
        ]);
    }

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
        $this->assertDatabaseHas('visitor_logs', ['ip_address' => '127.0.0.1']);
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
}
