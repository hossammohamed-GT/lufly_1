<?php
$locale = $translator instanceof \Core\Localization\Translator ? $translator->getLocale() : (string) config('localization.default', 'en');
$popup = null;
try {
    $popup = app(\Modules\HomePromotions\Services\HomePromotionService::class)->popup($locale);
} catch (\Throwable) {
    $popup = null;
}
if ($popup === null) {
    return;
}
$view->pushStyle('frontend/components/home-popup/home-popup.css');
$view->pushScript('frontend/components/home-popup/home-popup.js');
$title = (string) ($popup['title'] ?? $popup['message'] ?? '');
$description = (string) ($popup['description'] ?? '');
$eyebrow = (string) ($popup['eyebrow'] ?? '');
$image = (string) ($popup['image'] ?? '');
$alt = (string) ($popup['alt_text'] ?? $title);
$url = trim((string) ($popup['url'] ?? ''));
$cta = trans('home_promotions.popup_explore');
$delay = max(2000, min(3000, (int) ($popup['delay_ms'] ?? 2500)));
$minDuration = (int) config('home-promotions.popup.min_duration_ms', 1000);
$maxDuration = max($minDuration, (int) config('home-promotions.popup.max_duration_ms', 60000));
$duration = (int) ($popup['duration_ms'] ?? config('home-promotions.popup.duration_ms', 7000));
$duration = max($minDuration, min($maxDuration, $duration));
$width = max(1, (int) ($popup['image_width'] ?? 1280));
$height = max(1, (int) ($popup['image_height'] ?? 720));
?>
<div class="home-popup" data-home-popup data-delay="<?= $delay ?>" data-duration="<?= $duration ?>" data-pause-on-hover="true" hidden>
    <div class="home-popup-backdrop" aria-hidden="true"></div>
    <section class="home-popup-card" role="dialog" aria-modal="true" aria-labelledby="home-popup-title">
        <div class="home-popup-media">
            <img src="<?= e($image) ?>" alt="<?= e($alt) ?>" width="<?= $width ?>" height="<?= $height ?>" decoding="async">
        </div>
        <div class="home-popup-copy">
            <?php if ($eyebrow !== ''): ?><p class="home-popup-eyebrow"><?= e($eyebrow) ?></p><?php endif; ?>
            <h2 id="home-popup-title"><?= e($title) ?></h2>
            <p class="home-popup-description"><?= e($description) ?></p>
            <div class="home-popup-features">
                <div class="home-popup-feature">
                    <span class="home-popup-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3l7 5-7 5-7-5 7-5zm0 10v7M5 8l7 5 7-5"></path></svg></span>
                    <span><?= e(trans('home_promotions.popup_feature_experience')) ?></span>
                </div>
                <div class="home-popup-feature">
                    <span class="home-popup-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"></rect><rect x="14" y="4" width="6" height="6" rx="1"></rect><rect x="4" y="14" width="6" height="6" rx="1"></rect><rect x="14" y="14" width="6" height="6" rx="1"></rect></svg></span>
                    <span><?= e(trans('home_promotions.popup_feature_products')) ?></span>
                </div>
                <div class="home-popup-feature">
                    <span class="home-popup-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"></path></svg></span>
                    <span><?= e(trans('home_promotions.popup_feature_design')) ?></span>
                </div>
                <div class="home-popup-feature">
                    <span class="home-popup-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13v-2a8 8 0 0116 0v2M4 13h3v6H5a1 1 0 01-1-1v-5zm16 0h-3v6h2a1 1 0 001-1v-5zM17 19c0 2-2 3-5 3"></path></svg></span>
                    <span><?= e(trans('home_promotions.popup_feature_support')) ?></span>
                </div>
            </div>
            <div class="home-popup-actions">
                <a class="home-popup-continue" data-popup-explore href="<?= e($url !== '' ? $url : '#') ?>" data-popup-url="<?= e($url) ?>" <?= $url !== '' ? external_link_attrs($url) : 'aria-disabled="true"' ?>><?= e($cta) ?> <span aria-hidden="true">→</span></a>
                <button type="button" class="home-popup-checkmark" data-popup-checkmark aria-label="<?= e(trans('home_promotions.popup_checkmark')) ?>" title="<?= e(trans('home_promotions.popup_checkmark')) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"></path></svg>
                </button>
            </div>
        </div>
        <button type="button" class="home-popup-close" data-popup-close aria-label="<?= e(trans('home_promotions.popup_close')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
        </button>
        <div class="home-popup-countdown" aria-live="polite">
            <span><?= e(trans('home_promotions.popup_countdown')) ?></span>
            <strong data-popup-countdown><?= (string) max(0, (int) ceil($duration / 1000)) ?></strong>
        </div>
    </section>
</div>
