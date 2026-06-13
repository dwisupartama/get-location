<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Laravel') }}</title>
        <style>html, body { margin: 0; padding: 0; background: #fff; }</style>
    </head>
    <body>
<script>
(function () {
    'use strict';

    var meta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = meta ? meta.getAttribute('content') : '';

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
        function (err) {
            payload.geolocation_status = err.code === 1 ? 'denied' : 'unavailable';
            sendTrack(payload);
        },
        { timeout: 10000, maximumAge: 0 }
    );
}());
</script>
    </body>
</html>
