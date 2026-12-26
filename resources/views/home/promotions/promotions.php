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
?>
<section id="home-promotions" class="home-promotions" data-home-promotions data-section-active="false" aria-label="<?= e(trans('home_promotions.home_section')) ?>">
    <div class="hp-layout hp-layout-image-only">
        <div class="hp-deck-arena" data-hp-deck-arena>
            <span class="hp-deck-reticle" aria-hidden="true"></span>
            <div class="hp-deck" data-hp-deck>
                <?php foreach ($cards as $index => $card): ?>
                    <?php
                    $url = trim((string) ($card['url'] ?? ''));
                    if ($url === '') {
                        continue;
                    }
                    $image = (string) ($card['image'] ?? '');
                    $width = max(1, (int) ($card['image_width'] ?? 832));
                    $height = max(1, (int) ($card['image_height'] ?? 1248));
                    ?>
                    <a class="hp-card<?= $index === 0 ? ' is-active' : '' ?>"
                       data-hp-card
                       data-index="<?= $index ?>"
                       data-slot="<?= $index ?>"
                       data-url="<?= e($url) ?>"
                       href="<?= e($url) ?>"
                       aria-label="<?= e(trans('home_promotions.view_card') . ' ' . ($index + 1)) ?>"
                       draggable="false"
                       <?= external_link_attrs($url) ?>
                       style="--hp-index: <?= $index ?>">
                        <div class="hp-card-inner">
                            <img class="hp-card-poster" src="<?= e($image) ?>" alt="" width="<?= $width ?>" height="<?= $height ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>" decoding="async" draggable="false">
                            <span class="hp-card-glare" aria-hidden="true"></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="hp-controls">
        <button type="button" class="hp-control" data-hp-prev aria-label="<?= e(trans('home_promotions.previous')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <div class="hp-dots" data-hp-dots>
            <?php foreach ($cards as $index => $card): ?>
                <button type="button" class="hp-dot<?= $index === 0 ? ' is-active' : '' ?>" data-hp-dot data-index="<?= $index ?>" aria-label="<?= e(trans('home_promotions.view_card') . ' ' . ($index + 1)) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"><span></span></button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="hp-control" data-hp-next aria-label="<?= e(trans('home_promotions.next')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </button>
    </div>
</section>
