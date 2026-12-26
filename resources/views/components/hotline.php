<?php
if (!config('hotline.enabled', true)) {
    return;
}

$phone = (string) config('seo.business.telephone', '+90 850 3040 817');
try {
    $phone = trim((string) setting('contact_phone', $phone));
} catch (\Throwable) {
    // Keep the configured fallback when settings are temporarily unavailable.
}
if ($phone === '') {
    return;
}
$phoneHref = preg_replace('/[^+0-9]/', '', $phone) ?? '';
if ($phoneHref === '') {
    return;
}

$view->pushStyle('frontend/components/hotline/hotline.css');
$view->pushScript('frontend/components/hotline/hotline.js');
$initialDelay = max(0, (int) config('hotline.initial_delay_ms', 10000));
$visibleDuration = max(1000, (int) config('hotline.visible_duration_ms', 10000));
$repeatDelay = max(1000, (int) config('hotline.repeat_delay_ms', 30000));
$label = trans('contact.hotline_title');
$closeLabel = trans('common.close');
?>
<aside class="hotline-widget" data-hotline data-initial-delay="<?= $initialDelay ?>" data-visible-duration="<?= $visibleDuration ?>" data-repeat-delay="<?= $repeatDelay ?>" aria-label="<?= e($label) ?>" hidden>
    <a class="hotline-widget-link" href="tel:<?= e($phoneHref) ?>" aria-label="<?= e($label . ': ' . $phone) ?>">
        <span class="hotline-widget-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.69 2.8a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.33 1.84.56 2.8.69A2 2 0 0 1 22 16.92z"></path></svg>
        </span>
        <span class="hotline-widget-copy">
            <span class="hotline-widget-label"><?= e($label) ?></span>
            <span class="hotline-widget-phone" dir="ltr"><?= e($phone) ?></span>
        </span>
    </a>
    <button type="button" class="hotline-widget-close" data-hotline-close aria-label="<?= e($closeLabel) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
    </button>
</aside>
