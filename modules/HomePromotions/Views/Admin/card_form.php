<?php $view->layout('layouts.admin');
$card = $card ?? null;
$currentImage = trim((string) ($card['image_path'] ?? ''));
$hasCurrentImage = $currentImage !== '' && asset_file_exists($currentImage);
$linkUrl = old('link_url', (string) ($card['url'] ?? $card['link_url'] ?? ''));
$isActive = old('is_active', (string) ($card['is_active'] ?? 1));
$sortOrder = old('sort_order', (string) ($card['sort_order'] ?? 0));
$action = $card === null
    ? route('admin.home-promotions.cards.store')
    : route('admin.home-promotions.cards.update', ['id' => $card['id']]);
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="stack admin-form hp-admin-form" data-promotion-target-form>
    <?= csrf_field() ?>
    <input type="hidden" name="target_type" value="url">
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

    <fieldset class="admin-section">
        <legend><?= e(trans('home_promotions.link_url')) ?></legend>
        <div class="field">
            <label class="field-label" for="link_url"><?= e(trans('home_promotions.link_url')) ?></label>
            <input class="input" id="link_url" name="link_url" type="text" maxlength="255" value="<?= e($linkUrl) ?>" placeholder="https://example.com or /en/products/..." required>
            <p class="admin-hint"><?= e(trans('home_promotions.link_hint')) ?></p>
        </div>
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
<script src="<?= e(asset('frontend/admin/home-promotions.js')) ?>"></script>
