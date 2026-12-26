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
$view->pushStyle('frontend/vendor/fontawesome/css/fontawesome.min.css');
$view->pushStyle('frontend/vendor/fontawesome/css/solid.min.css');
$view->pushStyle('frontend/home/promotions/promotions.css');
$view->pushScript('frontend/home/promotions/promotions.js');
$first = $cards[0];
$firstTitle = (string) ($first['title'] ?? $first['message'] ?? '');
$firstDescription = (string) ($first['description'] ?? '');
$firstEyebrow = (string) ($first['eyebrow'] ?? '');
$firstCta = (string) ($first['cta_label'] ?? trans('home_promotions.view_card'));
$firstAlt = (string) ($first['alt_text'] ?? $firstTitle);
$firstUrl = (string) ($first['url'] ?? '');
$audio = asset('frontend/home/promotions/flip.wav');
?>
<section id="home-promotions" class="home-promotions" data-home-promotions data-section-active="false" data-page-active="true" data-card-audio="<?= e($audio) ?>" aria-labelledby="home-promotions-title">
    <header class="hp-heading">
        <p class="hp-eyebrow"><?= e(trans('home_promotions.section_eyebrow')) ?></p>
        <h2 id="home-promotions-title"><?= e(trans('home_promotions.section_title')) ?></h2>
        <p><?= e(trans('home_promotions.section_description')) ?></p>
    </header>

    <div class="hp-layout">
        <aside class="hp-detail" aria-live="polite">
            <div class="hp-detail-number-row">
                <span class="hp-detail-number" data-hp-detail-number>01 / <?= str_pad((string) count($cards), 2, '0', STR_PAD_LEFT) ?></span>
                <span class="hp-detail-rule" aria-hidden="true"></span>
            </div>
            <p class="hp-detail-eyebrow" data-hp-detail-eyebrow><?= e($firstEyebrow) ?></p>
            <h3 data-hp-detail-title><?= e($firstTitle) ?></h3>
            <p class="hp-detail-description" data-hp-detail-description><?= e($firstDescription) ?></p>
            <?php if ($firstUrl !== ''): ?>
                <a class="hp-detail-link" href="<?= e($firstUrl) ?>" data-hp-detail-link <?= external_link_attrs($firstUrl) ?>><span data-hp-link-label><?= e($firstCta) ?></span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <?php else: ?>
                <a class="hp-detail-link" href="#" data-hp-detail-link hidden></a>
            <?php endif; ?>
        </aside>

        <div class="hp-deck-arena" data-hp-deck-arena>
            <div class="hp-deck" data-hp-deck>
                <svg class="hp-card-orbit" viewBox="0 0 100 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <circle class="hp-card-orbit-light" cx="0" cy="0" r="1.8" vector-effect="non-scaling-stroke">
                        <animateMotion dur="7s" repeatCount="indefinite" calcMode="linear" path="M 50 1 H 88 Q 99 1 99 12 V 138 Q 99 149 88 149 H 12 Q 1 149 1 138 V 12 Q 1 1 12 1 Z"></animateMotion>
                    </circle>
                </svg>
                <?php foreach ($cards as $index => $card): ?>
                    <?php
                    $title = (string) ($card['title'] ?? $card['message'] ?? '');
                    $description = (string) ($card['description'] ?? '');
                    $eyebrow = (string) ($card['eyebrow'] ?? '');
                    $cta = (string) ($card['cta_label'] ?? trans('home_promotions.view_card'));
                    $url = (string) ($card['url'] ?? '');
                    $image = (string) ($card['image'] ?? '');
                    $alt = (string) ($card['alt_text'] ?? $title);
                    $width = max(1, (int) ($card['image_width'] ?? 832));
                    $height = max(1, (int) ($card['image_height'] ?? 1248));
                    ?>
                    <article class="hp-card<?= $index === 0 ? ' is-active' : '' ?>"
                             data-hp-card
                             data-index="<?= $index ?>"
                             data-slot="<?= $index ?>"
                             data-title="<?= e($title) ?>"
                             data-description="<?= e($description) ?>"
                             data-eyebrow="<?= e($eyebrow) ?>"
                             data-cta="<?= e($cta) ?>"
                             data-url="<?= e($url) ?>"
                             style="--hp-index: <?= $index ?>">
                        <div class="hp-card-inner">
                            <img class="hp-card-poster" src="<?= e($image) ?>" alt="<?= e($alt) ?>" width="<?= $width ?>" height="<?= $height ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>" decoding="async" draggable="false">
                            <div class="hp-card-label" data-hp-card-label aria-hidden="true">
                                <span class="hp-card-label-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <span class="hp-card-label-copy">
                                    <?php if ($eyebrow !== ''): ?><small><?= e($eyebrow) ?></small><?php endif; ?>
                                    <strong><?= e($title) ?></strong>
                                </span>
                            </div>
                            <button class="hp-card-expand" type="button" data-hp-expand="<?= $index ?>" aria-label="<?= e(trans('home_promotions.expand') . ': ' . $title) ?>">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <a class="hp-detail-link hp-mobile-explore" data-hp-mobile-explore href="<?= e($firstUrl) ?>" <?= $firstUrl !== '' ? external_link_attrs($firstUrl) : 'hidden' ?>><span data-hp-link-label><?= e($firstCta) ?></span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>

        <aside class="hp-index" aria-label="<?= e(trans('home_promotions.collection')) ?>">
            <p class="hp-index-title"><?= e(trans('home_promotions.collection')) ?></p>
            <nav class="hp-index-list">
                <?php foreach ($cards as $index => $card): ?>
                    <button class="hp-index-item<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-hp-index="<?= $index ?>">
                        <span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <strong><?= e((string) ($card['title'] ?? $card['message'] ?? '')) ?></strong>
                        <span class="hp-index-progress" data-hp-index-progress aria-hidden="true"><span></span></span>
                    </button>
                <?php endforeach; ?>
            </nav>
        </aside>
    </div>

    <div class="hp-controls">
        <button type="button" class="hp-control" data-hp-prev aria-label="<?= e(trans('home_promotions.previous')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <div class="hp-dots" data-hp-dots aria-label="<?= e(trans('home_promotions.section_title')) ?>">
            <?php foreach ($cards as $index => $card): ?>
                <button type="button" class="hp-dot<?= $index === 0 ? ' is-active' : '' ?>" data-hp-dot data-index="<?= $index ?>" aria-label="<?= e((string) ($card['title'] ?? $card['message'] ?? $index + 1)) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"><span></span></button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="hp-control" data-hp-next aria-label="<?= e(trans('home_promotions.next')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </button>
    </div>
</section>

<div class="hp-lightbox" data-hp-lightbox role="dialog" aria-modal="true" aria-labelledby="hp-lightbox-title" hidden>
    <div class="hp-lightbox-backdrop" data-hp-lightbox-close></div>
    <div class="hp-lightbox-panel">
        <button class="hp-lightbox-close" type="button" data-hp-lightbox-close aria-label="<?= e(trans('home_promotions.lightbox_close')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
        </button>
        <img class="hp-lightbox-image" data-hp-lightbox-image src="<?= e((string) ($first['image'] ?? '')) ?>" alt="<?= e($firstAlt) ?>">
        <div class="hp-lightbox-copy">
            <p class="hp-detail-eyebrow" data-hp-lightbox-eyebrow><?= e($firstEyebrow) ?></p>
            <h3 id="hp-lightbox-title" data-hp-lightbox-title><?= e($firstTitle) ?></h3>
            <p data-hp-lightbox-description><?= e($firstDescription) ?></p>
            <a class="hp-detail-link" data-hp-lightbox-link href="<?= e($firstUrl) ?>" <?= $firstUrl !== '' ? external_link_attrs($firstUrl) : 'hidden' ?>><span data-hp-link-label><?= e($firstCta) ?></span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>
