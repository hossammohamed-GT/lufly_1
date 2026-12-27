<?php
$locale = $translator instanceof \Core\Localization\Translator ? $translator->getLocale() : (string) config('localization.default', 'en');
$popup = null;
try {
    $popup = app(\Modules\HomePromotions\Services\HomePromotionService::class)->popup($locale);
} catch (\Throwable) {
    $popup = null;
}
$url = trim((string) ($popup['url'] ?? ''));
if ($popup === null || $url === '') {
    return;
}
$view->pushStyle('frontend/components/home-popup/home-popup.css');
$view->pushScript('frontend/components/home-popup/home-popup.js');
$image = (string) ($popup['image'] ?? '');
$delay = max(2000, min(60000, (int) ($popup['delay_ms'] ?? 2500)));
$minDuration = (int) config('home-promotions.popup.min_duration_ms', 1000);
$maxDuration = max($minDuration, (int) config('home-promotions.popup.max_duration_ms', 60000));
$duration = (int) ($popup['duration_ms'] ?? config('home-promotions.popup.duration_ms', 7000));
$duration = max($minDuration, min($maxDuration, $duration));
$width = max(1, (int) ($popup['image_width'] ?? 1280));
$height = max(1, (int) ($popup['image_height'] ?? 720));
?>
<div class="home-popup" data-home-popup data-delay="<?= $delay ?>" data-duration="<?= $duration ?>" data-pause-on-hover="true" hidden>
    <div class="home-popup-backdrop" aria-hidden="true"></div>
    <section class="home-popup-card" role="dialog" aria-modal="true" aria-label="<?= e(trans('home_promotions.popup_admin_title')) ?>">
        <a class="home-popup-image-link" data-popup-explore href="<?= e($url) ?>" data-popup-url="<?= e($url) ?>" aria-label="<?= e(trans('home_promotions.popup_explore')) ?>" draggable="false" <?= external_link_attrs($url) ?>>
            <img class="home-popup-image" src="<?= e($image) ?>" alt="" width="<?= $width ?>" height="<?= $height ?>" decoding="async" draggable="false">
        </a>
        <button type="button" class="home-popup-close" data-popup-close aria-label="<?= e(trans('home_promotions.popup_close')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
        </button>
    </section>
</div>
