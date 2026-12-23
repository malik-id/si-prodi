<?php

return [
    'display_timezone' => env('SIPRODI_DISPLAY_TIMEZONE', 'Asia/Makassar'),
    'evidence_disk' => 'private',
    'upload_max_mb' => (int) env('SIPRODI_UPLOAD_MAX_MB', 20),

    // Local scaffold only; production is always denied by User::canAccessPanel.
    'bootstrap_panel_enabled' => env('SIPRODI_BOOTSTRAP_PANEL_ENABLED', false),
];
