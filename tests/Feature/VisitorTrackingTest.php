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
}
