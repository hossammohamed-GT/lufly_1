<?php $view->layout('layouts.admin');
$popup = $popup ?? null;
$currentImage = trim((string) ($popup['image_path'] ?? ''));
$hasCurrentImage = $currentImage !== '' && asset_file_exists($currentImage);
$linkUrl = old('link_url', (string) ($popup['url'] ?? $popup['link_url'] ?? ''));
$isActive = old('is_active', (string) ($popup['is_active'] ?? 1));
$sortOrder = old('sort_order', (string) ($popup['sort_order'] ?? 0));
$delaySeconds = old('delay_seconds', $popup !== null ? (string) (((int) ($popup['delay_ms'] ?? 2500)) / 1000) : '2.5');
$durationMs = (int) ($popup['duration_ms'] ?? config('home-promotions.popup.duration_ms', 7000));
$durationSeconds = old('duration_seconds', (string) ($durationMs / 1000));
$minDurationSeconds = (int) config('home-promotions.popup.min_duration_ms', 1000) / 1000;
$maxDurationSeconds = (int) config('home-promotions.popup.max_duration_ms', 60000) / 1000;
$action = $popup === null
    ? route('admin.home-promotions.popup.store')
    : route('admin.home-promotions.popup.update_item', ['id' => $popup['id']]);
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="stack admin-form hp-admin-form" data-promotion-target-form>
    <?= csrf_field() ?>
    <input type="hidden" name="target_type" value="url">

    <fieldset class="admin-section">
        <legend><?= e(trans('home_promotions.image')) ?></legend>
        <?php if ($hasCurrentImage): ?>
            <div class="field">
                <span class="field-label"><?= e(trans('home_promotions.current_image')) ?></span>
                <img src="<?= e(asset($currentImage)) ?>" alt="" width="320" height="180" style="object-fit:cover;border-radius:8px;max-width:100%">
            </div>
        <?php endif; ?>
        <div class="field">
            <label class="field-label" for="image"><?= e(trans('home_promotions.image')) ?></label>
            <input class="input" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $hasCurrentImage ? '' : 'required' ?>>
            <span data-image-config hidden
                  data-orientation="landscape"
                  data-error="<?= e(trans('home_promotions.image_popup_error')) ?>"
                  data-invalid="<?= e(trans('home_promotions.image_invalid')) ?>"
                  data-checking="<?= e(trans('home_promotions.image_checking')) ?>"></span>
            <p class="admin-hint"><?= e(trans('home_promotions.image_popup_hint')) ?></p>
            <p class="admin-hint"><?= e(trans('home_promotions.image_popup_optimization_hint')) ?></p>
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

    <fieldset class="admin-section">
        <legend><?= e(trans('home_promotions.timing_hint')) ?></legend>
        <div class="grid grid-2">
            <div class="field">
                <label class="field-label" for="delay_seconds"><?= e(trans('home_promotions.delay_seconds')) ?></label>
                <input class="input" id="delay_seconds" name="delay_seconds" type="number" min="2" max="60" step="0.1" value="<?= e($delaySeconds) ?>" required>
            </div>
            <div class="field">
                <label class="field-label" for="duration_seconds"><?= e(trans('home_promotions.duration_seconds')) ?></label>
                <input class="input" id="duration_seconds" name="duration_seconds" type="number" value="<?= e($durationSeconds) ?>" min="<?= e((string) $minDurationSeconds) ?>" max="<?= e((string) $maxDurationSeconds) ?>" step="0.1" required>
            </div>
        </div>
        <p class="admin-hint"><?= e(trans('home_promotions.timing_hint')) ?></p>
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
        <?php if ($popup !== null): ?>
            <a class="btn btn-ghost" href="<?= e(route('admin.home-promotions.popup.create')) ?>"><?= e(trans('home_promotions.create_popup')) ?></a>
        <?php endif; ?>
    </div>
</form>
<script src="<?= e(asset('frontend/admin/home-promotions.js')) ?>"></script>
