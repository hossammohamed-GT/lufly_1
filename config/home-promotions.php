<?php declare(strict_types=1);

return [
    // Reference assets are local samples only. Admin-uploaded rows replace them.
    'use_samples' => true,

    'home' => [
        'enabled' => true,
        'section_visible' => true,
        'image' => [
            // The reference size is guidance; the mandatory rule is portrait 2:3.
            'reference_width' => 832,
            'reference_height' => 1248,
            'ratio_width' => 2,
            'ratio_height' => 3,
            'orientation' => 'portrait',
        ],
    ],

    'popup' => [
        'enabled' => false,
        'delay_ms' => 2500,
        'duration_ms' => 7000,
        'min_duration_ms' => 1000,
        'max_duration_ms' => 60000,
        'image' => [
            // 1280×720 is only an example; any landscape 16:9 resolution is valid.
            'example_width' => 1280,
            'example_height' => 720,
            'ratio_width' => 16,
            'ratio_height' => 9,
            'orientation' => 'landscape',
        ],
    ],
];
