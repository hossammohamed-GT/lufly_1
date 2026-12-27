<?php $view->layout('layouts.admin');
$card = $card ?? null;
$translations = $card['translations'] ?? [];
$currentImage = trim((string) ($card['image_path'] ?? ''));
$hasCurrentImage = $currentImage !== '' && asset_file_exists($currentImage);
$targetType = old('target_type', (string) ($card['target_type'] ?? 'url'));
$linkUrl = old('link_url', (string) ($card['link_url'] ?? ''));
$productId = old('product_id', (string) ($card['target_id'] ?? ''));
$isActive = old('is_active', (string) ($card['is_active'] ?? 1));
$sortOrder = old('sort_order', (string) ($card['sort_order'] ?? 0));
$action = $card === null ? route('admin.home-promotions.cards.store') : route('admin.home-promotions.cards.update', ['id' => $card['id']]);
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="stack admin-form hp-admin-form" data-promotion-target-form>
    <?= csrf_field() ?>
    <div class="admin-hint"><?= e(trans('home_promotions.database_note')) ?></div>

    <fieldset class="admin-section">
        <legend><?= e(trans('home_promotions.image')) ?></legend>
        <?php if ($hasCurrentImage): ?>
            <div class="field">
                <span class="field-label"><?= e(trans('home_promotions.current_image')) ?></span>
                <img src="<?= e(asset($currentImage)) ?>" alt="" width="166" height="249" style="object-fit:cover;border-radius:8px;max-width:100%">
            </div>
        <?php endif; ?>
        <div class="field">
            <label class="field-label" for="image"><?= e(trans('home_promotions.image')) ?></label>
            <input class="input" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $hasCurrentImage ? '' : 'required' ?>>
            <span data-image-config hidden
                  data-orientation="portrait"
                  data-error="<?= e(trans('home_promotions.image_home_error')) ?>"
                  data-invalid="<?= e(trans('home_promotions.image_invalid')) ?>"
                  data-checking="<?= e(trans('home_promotions.image_checking')) ?>"></span>
            <p class="admin-hint"><?= e(trans('home_promotions.image_home_hint')) ?></p>
            <p class="admin-hint hp-image-validation" data-image-validation role="alert" hidden></p>
        </div>
    </fieldset>

    <h2><?= e(trans('common.translations')) ?></h2>
    <div class="hp-translation-grid">
    <?php foreach ($locales as $locale): ?>
        <?php $tr = $translations[$locale] ?? []; ?>
        <fieldset class="translation-set hp-translation-card" data-translation-card="<?= e($locale) ?>">
            <legend><?= e(strtoupper($locale)) ?> — <?= e($localeNames[$locale] ?? $locale) ?></legend>
            <div class="field">
                <label class="field-label" for="message_<?= e($locale) ?>"><?= e(trans('home_promotions.title')) ?> (<?= e(strtoupper($locale)) ?>)<?= $locale === 'en' ? ' *' : '' ?></label>
                <input class="input" id="message_<?= e($locale) ?>" name="message_<?= e($locale) ?>" type="text" maxlength="500" value="<?= e(old('message_' . $locale, (string) ($tr['message'] ?? ''))) ?>" <?= $locale === 'en' ? 'required' : '' ?>>
            </div>
            <div class="field">
                <label class="field-label" for="eyebrow_<?= e($locale) ?>"><?= e(trans('home_promotions.eyebrow')) ?> (<?= e(strtoupper($locale)) ?>)</label>
                <input class="input" id="eyebrow_<?= e($locale) ?>" name="eyebrow_<?= e($locale) ?>" type="text" maxlength="150" value="<?= e(old('eyebrow_' . $locale, (string) ($tr['eyebrow'] ?? ''))) ?>">
            </div>
            <div class="field">
                <label class="field-label" for="description_<?= e($locale) ?>"><?= e(trans('home_promotions.description')) ?> (<?= e(strtoupper($locale)) ?>)</label>
                <textarea class="input" id="description_<?= e($locale) ?>" name="description_<?= e($locale) ?>" rows="4" maxlength="5000"><?= e(old('description_' . $locale, (string) ($tr['description'] ?? ''))) ?></textarea>
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label class="field-label" for="cta_<?= e($locale) ?>"><?= e(trans('home_promotions.cta')) ?> (<?= e(strtoupper($locale)) ?>)</label>
                    <input class="input" id="cta_<?= e($locale) ?>" name="cta_<?= e($locale) ?>" type="text" maxlength="150" value="<?= e(old('cta_' . $locale, (string) ($tr['cta_label'] ?? ''))) ?>">
                </div>
                <div class="field">
                    <label class="field-label" for="alt_text_<?= e($locale) ?>"><?= e(trans('home_promotions.alt_text')) ?> (<?= e(strtoupper($locale)) ?>)</label>
                    <input class="input" id="alt_text_<?= e($locale) ?>" name="alt_text_<?= e($locale) ?>" type="text" maxlength="255" value="<?= e(old('alt_text_' . $locale, (string) ($tr['alt_text'] ?? ''))) ?>">
                </div>
            </div>
        </fieldset>
    <?php endforeach; ?>
    </div>

    <fieldset class="admin-section">
        <legend><?= e(trans('home_promotions.target_type')) ?></legend>
        <div class="grid grid-2">
            <div class="field">
                <label class="field-label" for="target_type"><?= e(trans('home_promotions.target_type')) ?></label>
                <select class="input" id="target_type" name="target_type">
                    <option value="url" <?= $targetType === 'url' ? 'selected' : '' ?>><?= e(trans('home_promotions.target_url')) ?></option>
                    <option value="product" <?= $targetType === 'product' ? 'selected' : '' ?>><?= e(trans('home_promotions.target_product')) ?></option>
                </select>
            </div>
            <div class="field" data-target-url-field <?= $targetType === 'product' ? 'hidden' : '' ?>>
                <label class="field-label" for="link_url"><?= e(trans('home_promotions.link_url')) ?></label>
                <input class="input" id="link_url" name="link_url" type="text" maxlength="255" value="<?= e($linkUrl) ?>" placeholder="https://example.com or /en/products/...">
            </div>
            <div class="field" data-target-product-field <?= $targetType === 'product' ? '' : 'hidden' ?>>
                <label class="field-label" for="product_id"><?= e(trans('home_promotions.product_id')) ?></label>
                <select class="input" id="product_id" name="product_id">
                    <option value="">—</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>" <?= (string) $productId === (string) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?> (<?= e($product['slug']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <p class="admin-hint"><?= e(trans('home_promotions.link_hint')) ?></p>
    </fieldset>

    <div class="grid grid-2">
        <div class="field">
            <label class="field-label" for="is_active"><?= e(trans('home_promotions.status')) ?></label>
            <select class="input" id="is_active" name="is_active">
                <option value="1" <?= $isActive === '1' ? 'selected' : '' ?>><?= e(trans('common.active')) ?></option>
                <option value="0" <?= $isActive === '0' ? 'selected' : '' ?>><?= e(trans('common.inactive')) ?></option>
            </select>
        </div>
        <div class="field">
            <label class="field-label" for="sort_order"><?= e(trans('home_promotions.sort_order')) ?></label>
            <input class="input" id="sort_order" name="sort_order" type="number" value="<?= e($sortOrder) ?>">
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= e(trans('common.save')) ?></button>
        <a class="btn btn-ghost" href="<?= e(route('admin.home-promotions.index')) ?>"><?= e(trans('common.cancel')) ?></a>
    </div>
</form>
<script>
(function () {
    var form = document.querySelector('[data-promotion-target-form]');
    if (!form) return;
    var type = form.querySelector('[name="target_type"]');
    var urlField = form.querySelector('[data-target-url-field]');
    var productField = form.querySelector('[data-target-product-field]');
    function update() {
        var product = type.value === 'product';
        if (urlField) urlField.hidden = product;
        if (productField) productField.hidden = !product;
    }
    type.addEventListener('change', update);
    update();
})();
</script>
<script src="<?= e(asset('frontend/admin/home-promotions.js')) ?>"></script>
