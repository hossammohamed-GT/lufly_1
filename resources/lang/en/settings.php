<?php declare(strict_types=1);

return [
    'hotline_title' => 'Hotline timing',
    'hotline_description' => 'Set each hotline timing in seconds. These values are saved in Settings and used by the frontend widget.',
    'hotline_initial_delay' => 'Initial appearance delay (seconds)',
    'hotline_initial_delay_help' => 'How long to wait after a new page loads before the hotline first appears. Use 0 to show it immediately.',
    'hotline_visible_duration' => 'Visible duration (seconds)',
    'hotline_visible_duration_help' => 'How long the hotline stays visible. Hovering or focusing pauses the countdown; leaving restarts the full duration from the beginning.',
    'hotline_repeat_delay' => 'Repeat delay (seconds)',
    'hotline_repeat_delay_help' => 'How long to wait after an automatic hide on the same page before it appears again. A new page uses the initial delay instead.',
    'hotline_time_invalid' => 'Enter a whole number between :min and :max seconds.',
];
