<?php declare(strict_types=1);

return [
    // Reference assets are local samples only. Admin-uploaded rows replace them.
    'use_samples' => true,

    'home' => [
        'enabled' => true,
        'section_visible' => true,
        'image' => [
            // Reference dimensions are guidance only; any portrait image is valid.
            'reference_width' => 832,
            'reference_height' => 1248,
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
            // 1280×720 is only an example; any landscape image is valid.
            'example_width' => 1280,
            'example_height' => 720,
            'orientation' => 'landscape',
            // Large popup uploads are reduced proportionally, never upscaled.
            'max_width' => 3840,
            'max_height' => 2160,
        ],
    ],
];
