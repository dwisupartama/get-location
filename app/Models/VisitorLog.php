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
