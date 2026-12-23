<?php

return [
    'display_timezone' => env('SIPRODI_DISPLAY_TIMEZONE', 'Asia/Makassar'),
    'evidence_disk' => 'private',
    'upload_max_mb' => (int) env('SIPRODI_UPLOAD_MAX_MB', 20),

    // Development opt-in only; an active assignment is still mandatory.
    'bootstrap_panel_enabled' => env('SIPRODI_BOOTSTRAP_PANEL_ENABLED', false),
];
