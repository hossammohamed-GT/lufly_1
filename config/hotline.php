<?php declare(strict_types=1);

return [
    'enabled' => (bool) env('HOTLINE_ENABLED', true),
    // First appearance, visible time, and the wait before the next appearance.
    'initial_delay_ms' => (int) env('HOTLINE_INITIAL_DELAY_MS', 10000),
    'visible_duration_ms' => (int) env('HOTLINE_VISIBLE_DURATION_MS', 10000),
    'repeat_delay_ms' => (int) env('HOTLINE_REPEAT_DELAY_MS', 30000),
    // Upper bound for the seconds-based controls in the admin settings page.
    'max_seconds' => 86400,
];
