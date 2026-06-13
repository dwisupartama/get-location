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
