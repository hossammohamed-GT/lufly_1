<?php
$view->layout('layouts.admin');
$settings = (array) ($settings ?? []);
$hotlineMaxSeconds = (int) config('hotline.max_seconds', 86400);
$hotlineFields = [
    [
        'name' => 'hotline_initial_delay',
        'setting' => 'hotline_initial_delay_ms',
        'config' => 'initial_delay_ms',
        'fallback' => 10000,
        'minimum' => 0,
        'label' => trans('settings.hotline_initial_delay'),
        'hint' => trans('settings.hotline_initial_delay_help'),
    ],
    [
        'name' => 'hotline_visible_duration',
        'setting' => 'hotline_visible_duration_ms',
        'config' => 'visible_duration_ms',
        'fallback' => 10000,
        'minimum' => 1,
        'label' => trans('settings.hotline_visible_duration'),
        'hint' => trans('settings.hotline_visible_duration_help'),
    ],
    [
        'name' => 'hotline_repeat_delay',
        'setting' => 'hotline_repeat_delay_ms',
        'config' => 'repeat_delay_ms',
        'fallback' => 30000,
        'minimum' => 1,
        'label' => trans('settings.hotline_repeat_delay'),
        'hint' => trans('settings.hotline_repeat_delay_help'),
    ],
];
$hotlineValue = static function (array $field) use ($settings): float {
    $value = $settings[$field['setting']] ?? config('hotline.' . $field['config'], $field['fallback']);
    if (!is_numeric($value)) {
        $value = $field['fallback'];
    }
    return round(((float) $value) / 1000, 3);
};
?>
<form method="post" action="<?= e(route('admin.settings.update')) ?>" class="stack admin-form">
    <?= csrf_field() ?>
    <?= $view->component('input', ['name' => 'company_name', 'label' => 'Company name', 'value' => $settings['company_name'] ?? '', 'required' => true]) ?>
    <?= $view->component('input', ['name' => 'contact_email', 'label' => trans('common.email'), 'type' => 'email', 'value' => $settings['contact_email'] ?? '', 'required' => true]) ?>
    <?= $view->component('input', ['name' => 'contact_phone', 'label' => trans('common.phone'), 'value' => $settings['contact_phone'] ?? '']) ?>
    <?= $view->component('input', ['name' => 'default_meta_description', 'label' => 'Default meta description', 'value' => $settings['default_meta_description'] ?? '']) ?>
    <fieldset class="translation-set">
        <legend><?= e(trans('settings.hotline_title')) ?></legend>
        <p class="admin-hint"><?= e(trans('settings.hotline_description')) ?></p>
        <?php foreach ($hotlineFields as $field): ?>
            <?= $view->component('input', [
                'name' => $field['name'],
                'label' => $field['label'],
                'type' => 'number',
                'value' => $hotlineValue($field),
                'min' => $field['minimum'],
                'max' => $hotlineMaxSeconds,
                'step' => 1,
                'required' => true,
                'hint' => $field['hint'],
            ]) ?>
        <?php endforeach; ?>
    </fieldset>
    <?= $view->component('button', ['label' => trans('common.save'), 'variant' => 'primary', 'type' => 'submit']) ?>
</form>
