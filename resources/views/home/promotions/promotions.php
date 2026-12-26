<?php
$locale = $translator instanceof \Core\Localization\Translator ? $translator->getLocale() : (string) config('localization.default', 'en');
$cards = [];
try {
    $cards = app(\Modules\HomePromotions\Services\HomePromotionService::class)->cards($locale);
} catch (\Throwable) {
    $cards = [];
}
if ($cards === []) {
    return;
}
$view->pushStyle('frontend/home/promotions/promotions.css');
$view->pushScript('frontend/home/promotions/promotions.js');
$first = $cards[0];
$audio = asset('frontend/home/promotions/flip.wav');
?>
<section id="home-promotions" class="home-promotions" data-home-promotions data-section-active="false" data-flip-audio="<?= e($audio) ?>" aria-labelledby="home-promotions-title">
    <header class="hp-heading">
        <p class="hp-eyebrow"><?= e(trans('home_promotions.section_eyebrow')) ?></p>
        <h2 id="home-promotions-title"><?= e(trans('home_promotions.section_title')) ?></h2>
        <p><?= e(trans('home_promotions.section_description')) ?></p>
    </header>

    <div class="hp-layout">
        <div class="hp-deck" data-hp-deck>
            <?php foreach ($cards as $index => $card): ?>
                <?php
                $title = (string) ($card['title'] ?? $card['message'] ?? '');
                $description = (string) ($card['description'] ?? '');
                $eyebrow = (string) ($card['eyebrow'] ?? '');
                $cta = (string) ($card['cta_label'] ?? trans('home_promotions.flip'));
                $url = (string) ($card['url'] ?? '');
                $image = (string) ($card['image'] ?? '');
                $alt = (string) ($card['alt_text'] ?? $title);
                $width = max(1, (int) ($card['image_width'] ?? 832));
                $height = max(1, (int) ($card['image_height'] ?? 1248));
                ?>
                <article class="hp-card<?= $index === 0 ? ' is-active' : '' ?>"
                         data-hp-card
                         data-index="<?= $index ?>"
                         data-title="<?= e($title) ?>"
                         data-description="<?= e($description) ?>"
                         data-eyebrow="<?= e($eyebrow) ?>"
                         data-cta="<?= e($cta) ?>"
                         data-url="<?= e($url) ?>"
                         style="--hp-index: <?= $index ?>">
                    <div class="hp-card-inner">
                        <button class="hp-card-face hp-card-front" type="button" data-hp-flip aria-label="<?= e(trans('home_promotions.flip') . ': ' . $title) ?>">
                            <img src="<?= e($image) ?>" alt="<?= e($alt) ?>" width="<?= $width ?>" height="<?= $height ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>" decoding="async" draggable="false">
                            <span class="hp-card-shade" aria-hidden="true"></span>
                            <span class="hp-card-front-caption">
                                <?php if ($eyebrow !== ''): ?><span><?= e($eyebrow) ?></span><?php endif; ?>
                                <strong><?= e($title) ?></strong>
                            </span>
                            <?php if (!empty($card['sample'])): ?><span class="hp-sample-badge"><?= e(trans('home_promotions.sample_badge')) ?></span><?php endif; ?>
                        </button>
                        <div class="hp-card-face hp-card-back">
                            <?php if ($eyebrow !== ''): ?><span class="hp-card-back-eyebrow"><?= e($eyebrow) ?></span><?php endif; ?>
                            <h3><?= e($title) ?></h3>
                            <p><?= e($description) ?></p>
                            <?php if ($url !== ''): ?>
                                <a class="hp-card-cta" href="<?= e($url) ?>" <?= external_link_attrs($url) ?>><?= e($cta) ?> <span aria-hidden="true">→</span></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="hp-detail" aria-live="polite">
            <span class="hp-detail-number" data-hp-detail-number>01 / <?= str_pad((string) count($cards), 2, '0', STR_PAD_LEFT) ?></span>
            <p class="hp-detail-eyebrow" data-hp-detail-eyebrow><?= e((string) ($first['eyebrow'] ?? '')) ?></p>
            <h3 data-hp-detail-title><?= e((string) ($first['title'] ?? $first['message'] ?? '')) ?></h3>
            <p data-hp-detail-description><?= e((string) ($first['description'] ?? '')) ?></p>
            <?php if ((string) ($first['url'] ?? '') !== ''): ?>
                <a href="<?= e((string) $first['url']) ?>" data-hp-detail-link <?= external_link_attrs((string) $first['url']) ?>><?= e((string) ($first['cta_label'] ?? trans('home_promotions.flip'))) ?> <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <a href="#" data-hp-detail-link hidden></a>
            <?php endif; ?>
        </aside>
    </div>

    <div class="hp-controls">
        <button type="button" class="hp-control" data-hp-prev aria-label="<?= e(trans('home_promotions.previous')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <div class="hp-dots" data-hp-dots aria-label="<?= e(trans('home_promotions.section_title')) ?>">
            <?php foreach ($cards as $index => $card): ?>
                <button type="button" class="hp-dot<?= $index === 0 ? ' is-active' : '' ?>" data-hp-dot data-index="<?= $index ?>" aria-label="<?= e((string) ($card['title'] ?? $card['message'] ?? $index + 1)) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"></button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="hp-control" data-hp-next aria-label="<?= e(trans('home_promotions.next')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </button>
        <button type="button" class="hp-autoplay" data-hp-autoplay data-autoplay-label="<?= e(trans('home_promotions.autoplay')) ?>" data-pause-label="<?= e(trans('home_promotions.pause')) ?>" aria-pressed="true">
            <span class="hp-autoplay-dot" aria-hidden="true"></span>
            <span data-hp-autoplay-label><?= e(trans('home_promotions.autoplay')) ?></span>
        </button>
    </div>
</section>
