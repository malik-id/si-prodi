<?php

return [
    'display_timezone' => env('SIPRODI_DISPLAY_TIMEZONE', 'Asia/Makassar'),
    'evidence_disk' => 'private',
    'renderer_python' => env('SIPRODI_RENDERER_PYTHON', 'python3'),
    'upload_max_mb' => (int) env('SIPRODI_UPLOAD_MAX_MB', 20),

    // Development opt-in only; an active assignment is still mandatory.
    'bootstrap_panel_enabled' => env('SIPRODI_BOOTSTRAP_PANEL_ENABLED', false),
];
