<?php
use Modules\Products\Services\ProductFeatureIconCatalog;
use Modules\Products\Services\ProductService;
use Modules\Products\Services\ProductVisibility;
$pid = (int) $product->id;
$payload = $payloads[$pid] ?? [];
$card = $cards[$pid] ?? [];
$media = $mediaState[$pid] ?? ['photo' => false, 'drawing' => false, 'ready' => false];
$cover = $covers[$pid] ?? null;
$gallery = $galleries[$pid] ?? [];
$isFeatured = !empty($payload['is_featured']);
$isNew = !empty($payload['is_new']);
$status = (string) ($payload['status'] ?? $product->status);
$isPublic = in_array($status, ProductVisibility::PUBLIC_STATUSES, true) && $media['ready'];
$image = trim((string) ($payload['image'] ?? ''));
$productChips = $chips[$pid] ?? [];
$finishSpec = $finishSpecs[$pid] ?? null;
$categoryId = (int) ($payload['category_id'] ?? 0);
$categoryLabel = $categoryId > 0 ? ($categoryPaths[$categoryId] ?? ('#' . $categoryId)) : '';
$familyMembers = $members[$pid] ?? [];
$productReasons = $reasons[$pid] ?? [];
$price = (float) ($payload['price'] ?? 0);
$stock = (string) ($payload['stock_status'] ?? 'in_stock');
$fallbackLocale = (string) config('localization.fallback', 'en');
$fmtPrice = static fn (float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
$quickSpecs = [];
foreach ($product->specs() as $specRow) {
    $rawKey = (string) ($specRow['spec_key'] ?? '');
    if (mb_strtolower(trim($rawKey)) === 'finish') {
        continue;
    }
    $translations = is_array($specRow['translations'] ?? null) ? $specRow['translations'] : [];
    $chosen = $translations[$locale] ?? $translations[$fallbackLocale] ?? [];
    $quickSpecs[] = [
        'id' => (int) ($specRow['id'] ?? 0),
        'key' => (string) ($chosen['spec_key'] ?? $rawKey),
        'value' => (string) ($chosen['spec_value'] ?? ($specRow['spec_value'] ?? '')),
        'unit' => (string) ($specRow['unit'] ?? ''),
    ];
    if (count($quickSpecs) >= 4) {
        break;
    }
}
?>
<article class="adm-card<?= $isFeatured ? ' is-featured' : '' ?>"
         data-product-card="<?= $pid ?>"
         data-id="<?= $pid ?>"
         data-inline-url="<?= e(route('admin.products.inline', ['id' => $pid])) ?>"
         data-featured-url="<?= e(route('admin.products.toggle-featured', ['id' => $pid])) ?>"
         data-card-url="<?= e(route('admin.products.card', ['id' => $pid])) ?>"
         data-editor-url="<?= e(route('admin.products.editor', ['id' => $pid])) ?>"
         data-media-url="<?= e(route('admin.products.media-fragment', ['id' => $pid])) ?>"
         data-delete-url="<?= e(route('admin.products.destroy', ['id' => $pid])) ?>">
    <div class="adm-card-face" data-card-face>
        <div class="adm-card-media">
            <?php if (count($gallery) >= 2): ?>
                <?php $slides = array_map(static fn (array $g): array => [ 'attachment_id' => (int) $g['attachment_id'], 'path' => (string) $g['path'], 'section' => (string) ($g['section'] ?? 'photos'), 'src' => asset((string) $g['path']), ], $gallery); ?>
                <div class="adm-carousel" data-carousel data-gallery="<?= e((string) json_encode($slides)) ?>">
                    <button type="button" class="adm-cover" data-lightbox="product" data-carousel-stage
                            data-attachment-id="<?= (int) $slides[0]['attachment_id'] ?>" data-product-id="<?= $pid ?>"
                            data-path="<?= e($slides[0]['path']) ?>" data-section="photos"
                            data-caption="<?= e((string) ($payload['model_code'] ?? '') . ' · ' . (string) ($payload['name'] ?? '')) ?>"
                            title="<?= e(trans('products.images_title')) ?>">
                        <img src="<?= e($slides[0]['src']) ?>" alt="<?= e((string) ($payload['name'] ?? '')) ?>" loading="lazy" data-carousel-img>
                    </button>
                    <button type="button" class="adm-carousel-arrow is-prev" data-carousel-prev aria-label="<?= e(trans('products.carousel_prev')) ?>">‹</button>
                    <button type="button" class="adm-carousel-arrow is-next" data-carousel-next aria-label="<?= e(trans('products.carousel_next')) ?>">›</button>
                    <span class="adm-carousel-count" data-carousel-count>1 / <?= count($slides) ?></span>
                    <?php foreach ($slides as $slide): ?>
                        <button type="button" class="adm-carousel-slide" data-carousel-trigger data-lightbox="product" hidden
                                data-attachment-id="<?= (int) $slide['attachment_id'] ?>" data-path="<?= e($slide['path']) ?>"
                                data-section="<?= e($slide['section']) ?>"
                                data-caption="<?= e((string) ($payload['model_code'] ?? '') . ' · ' . (string) ($payload['name'] ?? '')) ?>">
                            <img src="<?= e($slide['src']) ?>" alt="" loading="lazy" decoding="async">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($cover !== null && $image !== ''): ?>
                <button type="button" class="adm-cover" data-lightbox="product"
                        data-attachment-id="<?= (int) $cover['attachment_id'] ?>" data-product-id="<?= $pid ?>"
                        data-path="<?= e((string) $cover['path']) ?>" data-section="<?= e((string) $cover['section']) ?>"
                        data-caption="<?= e((string) ($payload['model_code'] ?? '') . ' · ' . (string) ($payload['name'] ?? '')) ?>"
                        title="<?= e(trans('products.images_title')) ?>">
                    <img src="<?= e(asset($image)) ?>" alt="<?= e((string) ($payload['name'] ?? '')) ?>" loading="lazy">
                </button>
            <?php else: ?>
                <button type="button" class="adm-cover adm-cover-empty" data-expand-editor data-editor-step="media" title="<?= e(trans('products.images_title')) ?>">
                    <span class="adm-noimg"><?= e(trans('products.no_image')) ?></span>
                </button>
            <?php endif; ?>
            <button type="button" class="adm-star<?= $isFeatured ? ' is-on' : '' ?>" data-featured-toggle
                    title="<?= e(trans('products.featured_toggle')) ?>" aria-pressed="<?= $isFeatured ? 'true' : 'false' ?>">★</button>
            <button type="button" class="adm-new-pill<?= $isNew ? ' is-on' : '' ?>" data-new-toggle
                    title="<?= e(trans('products.new_toggle')) ?>" aria-pressed="<?= $isNew ? 'true' : 'false' ?>"><?= e(trans('common.new')) ?></button>
            <span class="adm-card-visibility adm-status-badge<?= $isPublic ? ' is-live' : '' ?>" title="<?= e(trans('common.status')) ?>">
                <span class="adm-status-dot<?= $isPublic ? ' is-live' : '' ?>" aria-hidden="true"></span>
                <?= e(trans($isPublic ? 'products.visible' : 'products.hidden')) ?>
            </span>
        </div>

        <div class="adm-card-body">
            <div class="adm-card-heading">
                <div>
                    <span class="adm-card-eyebrow"><?= e(trans('products.admin_product')) ?></span>
                    <h3 class="adm-card-title"><span data-inline="name" data-locale="<?= e($locale) ?>" tabindex="0"><?= e((string) ($payload['name'] ?? '')) ?></span></h3>
                </div>
                <a class="adm-view-link" href="<?= e(route('products.show', ['slug' => (string) ($payload['slug'] ?? '')])) ?>" target="_blank" rel="noopener" title="<?= e(trans('common.view')) ?>" aria-label="<?= e(trans('common.view')) ?>">↗</a>
            </div>

            <div class="adm-card-codes">
                <code data-inline="model_code" tabindex="0"><?= e((string) ($payload['model_code'] ?? '')) ?></code>
                <span class="adm-slug">/<span data-inline="slug" tabindex="0"><?= e((string) ($payload['slug'] ?? '')) ?></span></span>
                <span class="adm-priority" title="<?= e(trans('products.priority_order')) ?>">↕ <span data-inline="sort_order" data-input-type="number" data-sort-order-display tabindex="0"><?= (int) ($payload['sort_order'] ?? 0) ?></span></span>
            </div>

            <div class="adm-field adm-category-field">
                <span><?= e(trans('common.category')) ?></span>
                <button type="button" class="input input-sm adm-catbtn<?= $categoryId > 0 ? '' : ' is-empty' ?>"
                        data-cat-picker data-category-id="<?= $categoryId ?>" title="<?= e(trans('products.choose_category')) ?>">
                    <span data-cat-label><?= e($categoryLabel !== '' ? $categoryLabel : trans('products.choose_category')) ?></span>
                    <span class="adm-catbtn-caret">▾</span>
                </button>
            </div>

            <div class="adm-card-section adm-family-section">
                <div class="adm-card-section-head"><span class="adm-card-section-label"><?= e(trans('products.family_label')) ?></span></div>
                <div class="adm-family">
                    <?php if ($familyMembers !== []): ?>
                        <span class="adm-family-dots">
                            <?php foreach ($familyMembers as $member): ?>
                                <?php $memberUrl = route('admin.products.card', ['id' => (int) $member['id']]); $memberTitle = trim((string) $member['finish_label'] . ' · ' . (string) $member['model_code'], ' ·'); ?>
                                <button type="button" class="adm-family-dot adm-swatch adm-swatch--<?= e($member['finish_key']) ?><?= (int) $member['id'] === $pid ? ' is-active' : '' ?>"
                                        data-member-card="<?= e($memberUrl) ?>" title="<?= e($memberTitle) ?>" aria-pressed="<?= (int) $member['id'] === $pid ? 'true' : 'false' ?>"></button>
                            <?php endforeach; ?>
                        </span>
                        <span class="adm-family-count"><?= count($familyMembers) ?></span>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-ghost adm-family-add" data-add-color
                            data-url="<?= e(route('admin.products.add-color', ['id' => $pid])) ?>"
                            data-confirm="<?= e(trans('products.family_add_confirm')) ?>"
                            title="<?= e(trans('products.family_add')) ?>">+ <?= e(trans('products.family_add')) ?></button>
                </div>
                <div class="adm-finish-row">
                    <button type="button" class="adm-finish-btn" data-finish-open data-locale="<?= e($locale) ?>"
                            data-value="<?= e((string) ($finishSpec['value'] ?? '')) ?>" title="<?= e(trans('products.finish_picker')) ?>">
                        <span class="adm-swatches" data-finishes>
                            <?php foreach ((array) ($card['finishes'] ?? []) as $finish): ?>
                                <i class="adm-swatch adm-swatch--<?= e((string) ($finish['key'] ?? 'neutral')) ?>" title="<?= e((string) ($finish['label'] ?? '')) ?>"></i>
                            <?php endforeach; ?>
                        </span>
                        <?php if ($finishSpec !== null): ?>
                            <span class="adm-finish-text"><?= e($finishSpec['value']) ?></span>
                        <?php else: ?>
                            <span class="adm-finish-text is-muted"><?= e(trans('products.no_finish')) ?></span>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <div class="adm-card-section adm-specs-section">
                <div class="adm-card-section-head"><span class="adm-card-section-label"><?= e(trans('products.admin_quick_specs')) ?></span><span class="adm-edit-note"><?= e(trans('products.admin_click_to_edit')) ?></span></div>
                <?php if ($quickSpecs !== []): ?>
                    <div class="adm-spec-grid">
                        <?php foreach ($quickSpecs as $spec): ?>
                            <div class="adm-spec-item">
                                <span class="adm-spec-label"><?= e($spec['key']) ?></span>
                                <span class="adm-spec-value" data-inline="spec_value" data-spec-id="<?= $spec['id'] ?>" data-locale="<?= e($locale) ?>" data-value="<?= e($spec['value']) ?>" tabindex="0"><?= e($spec['value']) ?></span>
                                <?php if ($spec['unit'] !== ''): ?><small><?= e($spec['unit']) ?></small><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <button type="button" class="adm-spec-add" data-expand-editor data-editor-step="specs">+ <?= e(trans('products.spec_add')) ?></button>
                <?php endif; ?>
            </div>

            <div class="adm-card-section adm-features-section">
                <div class="adm-card-section-head"><span class="adm-card-section-label"><?= e(trans('products.section_features')) ?></span></div>
                <div class="adm-chips">
                    <?php foreach ($productChips as $chip): ?>
                        <button type="button" class="adm-chip" data-feature-chip
                                data-feature-id="<?= (int) $chip['id'] ?>" data-preset-id="<?= (int) ($chip['preset_id'] ?? 0) ?>" data-locale="<?= e($locale) ?>"
                                data-value="<?= e((string) ($chip['value_raw'] ?? $chip['value'])) ?>" title="<?= e(trans('products.feature_pick_title')) ?>">
                            <span class="adm-chip-icon"><?= ProductFeatureIconCatalog::svg($chip['icon']) ?></span>
                            <span class="adm-chip-label"><?= e($chip['label']) ?></span><strong><?= e($chip['value']) ?></strong>
                        </button>
                    <?php endforeach; ?>
                    <?php if (count($productChips) < 6): ?>
                        <button type="button" class="adm-chip adm-chip-add" data-feature-add data-locale="<?= e($locale) ?>" title="<?= e(trans('products.feature_add')) ?>">+ <?= e(trans('products.feature_add')) ?></button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="adm-card-row adm-commerce-row">
                <label class="adm-field"><span><?= e(trans('common.price')) ?></span><span class="adm-price" data-inline="price" data-input-type="number" data-value="<?= e($fmtPrice($price)) ?>" tabindex="0"><?= e($fmtPrice($price)) ?></span></label>
                <label class="adm-field"><span><?= e(trans('products.stock_in_stock')) ?></span><select class="input input-sm" data-inline-select="stock_status">
                    <?php foreach (ProductService::STOCK_STATUSES as $stockOption): ?><option value="<?= $stockOption ?>" <?= $stock === $stockOption ? 'selected' : '' ?>><?= e(trans('products.stock_' . $stockOption)) ?></option><?php endforeach; ?>
                </select></label>
                <label class="adm-field"><span><?= e(trans('common.status')) ?></span><select class="input input-sm" data-inline-select="status">
                    <?php foreach (ProductService::STATUSES as $statusOption): ?><option value="<?= $statusOption ?>" <?= $status === $statusOption ? 'selected' : '' ?>><?= e(trans('common.' . $statusOption)) ?></option><?php endforeach; ?>
                </select></label>
            </div>

            <?php if ($mode === 'incomplete' && $productReasons !== []): ?>
                <div class="adm-reasons"><span class="adm-reasons-label"><?= e(trans('products.missing_label')) ?></span><?php foreach ($productReasons as $reason): ?><span class="adm-reason"><?= e(trans('products.reason_' . $reason)) ?></span><?php endforeach; ?></div>
            <?php elseif (!$media['ready']): ?>
                <p class="adm-media-warn"><?= e(trans('products.hidden_media_incomplete')) ?>: <?= e(trans($media['photo'] ? 'products.main_image_present' : 'products.main_image_missing')) ?> · <?= e(trans($media['drawing'] ? 'products.drawing_present' : 'products.drawing_missing')) ?></p>
            <?php endif; ?>

            <div class="adm-card-actions">
                <button type="button" class="btn btn-sm btn-secondary adm-edit-all" data-expand-editor data-editor-step="basics" aria-expanded="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z"/><path d="m13.5 7.5 3 3"/></svg>
                    <?= e(trans('products.more_details')) ?> <span data-expand-caret>▾</span>
                </button>
                <button type="button" class="btn btn-sm btn-ghost adm-media-details" data-expand-editor data-editor-step="media">
                    <?= e(trans('products.technical_drawings')) ?>
                </button>
                <button type="button" class="btn btn-sm btn-ghost adm-delete-button" data-delete-product data-confirm="<?= e(trans('products.delete_product_confirm')) ?>" aria-label="<?= e(trans('common.delete')) ?>">×</button>
            </div>
        </div>
    </div>
    <div class="adm-card-editor" data-editor hidden></div>
</article>
