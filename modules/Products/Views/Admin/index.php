<?php
use Modules\Products\Services\ProductService;
$view->layout('layouts.admin');
$isIncomplete = $mode === 'incomplete';
$gridState = [
    'q' => (string) $filters['search'],
    'status' => (string) $filters['status'],
    'sort' => (string) $filters['sort'],
    'featured' => !empty($filters['featured']) ? 1 : 0,
    'is_new' => !empty($filters['is_new']) ? 1 : 0,
    'incomplete' => $isIncomplete || !empty($filters['incomplete']) ? 1 : 0,
    'category_id' => (int) $filters['category_id'],
    'page' => (int) $filters['page'],
];
$categoryOptions = [];
$walkCategoryOptions = static function (array $nodes, string $prefix = '') use (&$walkCategoryOptions, &$categoryOptions): void {
    foreach ($nodes as $node) {
        $path = trim($prefix . ' › ' . $node['name'], ' ›');
        $categoryOptions[] = ['id' => (int) $node['id'], 'name' => $path];
        $walkCategoryOptions((array) ($node['children'] ?? []), $path);
    }
};
$walkCategoryOptions($categoryTree);
?>
<div class="adm-browser" data-products-browser
     data-mode="<?= e($mode) ?>"
     data-grid-url="<?= e(route('admin.products.grid')) ?>"
     data-draft-url="<?= e(route('admin.products.draft')) ?>">
    <div class="adm-products-workspace">
        <div class="adm-products-main">
            <header class="adm-products-intro">
                <div class="adm-products-intro-copy">
                    <span class="adm-section-kicker"><?= e(trans('common.products')) ?></span>
                    <h2><?= e($isIncomplete ? trans('products.incomplete_title') : trans('products.admin_title')) ?></h2>
                    <p><?= e(trans('products.admin_intro')) ?></p>
                </div>
                <div class="adm-products-intro-actions">
                    <span class="adm-result-count"><strong data-grid-total><?= (int) $grid['total'] ?></strong><span><?= e(trans('products.admin_results')) ?></span></span>
                    <button type="button" class="btn btn-primary adm-add-product" data-add-product>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        <?= e(trans('common.create_product')) ?>
                    </button>
                </div>
            </header>

            <?php if ($isIncomplete): ?>
                <div class="adm-incomplete-summary">
                    <strong><?= e(trans('products.incomplete_title')) ?>: <?= (int) $incompleteTotal ?></strong>
                    <?php foreach (['photo', 'drawing', 'name', 'category', 'price', 'features', 'finish'] as $reason): ?>
                        <?php if (!empty($reasonSummary[$reason])): ?>
                            <span class="adm-reason"><?= e(trans('products.reason_' . $reason)) ?> · <?= (int) $reasonSummary[$reason] ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="adm-filter-panel" aria-label="<?= e(trans('products.admin_filters')) ?>">
                <div class="admin-toolbar adm-filters" data-grid-filters>
                    <label class="adm-filter-field adm-filter-search">
                        <span class="visually-hidden"><?= e(trans('common.search')) ?></span>
                        <input class="input" type="search" data-filter="q" value="<?= e($gridState['q']) ?>"
                               placeholder="<?= e(trans('products.search_placeholder')) ?>" aria-label="<?= e(trans('common.search')) ?>">
                    </label>
                    <label class="adm-filter-field">
                        <span class="visually-hidden"><?= e(trans('common.category')) ?></span>
                        <select class="input" data-filter="category_id" aria-label="<?= e(trans('common.category')) ?>">
                            <option value=""><?= e(trans('common.all_categories')) ?></option>
                            <?php foreach ($categoryOptions as $categoryOption): ?>
                                <option value="<?= (int) $categoryOption['id'] ?>" <?= $gridState['category_id'] === (int) $categoryOption['id'] ? 'selected' : '' ?>><?= e($categoryOption['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="adm-filter-field">
                        <span class="visually-hidden"><?= e(trans('common.status')) ?></span>
                        <select class="input" data-filter="status" aria-label="<?= e(trans('common.status')) ?>">
                            <option value=""><?= e(trans('products.filter_all_statuses')) ?></option>
                            <?php foreach (ProductService::STATUSES as $statusOption): ?>
                                <option value="<?= $statusOption ?>" <?= $gridState['status'] === $statusOption ? 'selected' : '' ?>><?= e(trans('common.' . $statusOption)) ?></option>
                            <?php endforeach; ?>
                            <option value="not_live" <?= $gridState['status'] === 'not_live' ? 'selected' : '' ?>><?= e(trans('products.filter_not_live')) ?></option>
                        </select>
                    </label>
                    <label class="adm-filter-field">
                        <span class="visually-hidden"><?= e(trans('products.sort_label')) ?></span>
                        <select class="input" data-filter="sort" aria-label="<?= e(trans('products.sort_label')) ?>">
                            <option value="model" <?= $gridState['sort'] === 'model' ? 'selected' : '' ?>><?= e(trans('products.sort_model')) ?></option>
                            <option value="name" <?= $gridState['sort'] === 'name' ? 'selected' : '' ?>><?= e(trans('products.sort_name')) ?></option>
                            <option value="newest" <?= $gridState['sort'] === 'newest' ? 'selected' : '' ?>><?= e(trans('products.sort_newest')) ?></option>
                            <option value="curated" <?= $gridState['sort'] === 'curated' ? 'selected' : '' ?>><?= e(trans('products.sort_curated')) ?></option>
                        </select>
                    </label>
                </div>
                <div class="adm-filter-options">
                    <button type="button" class="adm-chip-toggle<?= $gridState['featured'] ? ' is-on' : '' ?>" data-filter-toggle="featured" aria-pressed="<?= $gridState['featured'] ? 'true' : 'false' ?>">★ <?= e(trans('common.featured')) ?></button>
                    <button type="button" class="adm-chip-toggle<?= $gridState['is_new'] ? ' is-on' : '' ?>" data-filter-toggle="is_new" aria-pressed="<?= $gridState['is_new'] ? 'true' : 'false' ?>"><?= e(trans('common.new')) ?></button>
                </div>
            </section>

            <nav class="adm-category-pills" data-category-pills aria-label="<?= e(trans('products.admin_categories')) ?>">
                <button type="button" class="adm-category-pill<?= $gridState['category_id'] === 0 ? ' is-active' : '' ?>" data-category-pill="0" aria-pressed="<?= $gridState['category_id'] === 0 ? 'true' : 'false' ?>"><?= e(trans('products.all_products')) ?></button>
                <?php foreach ($categoryTree as $categoryOption): ?>
                    <button type="button" class="adm-category-pill<?= $gridState['category_id'] === (int) $categoryOption['id'] ? ' is-active' : '' ?>" data-category-pill="<?= (int) $categoryOption['id'] ?>" aria-pressed="<?= $gridState['category_id'] === (int) $categoryOption['id'] ? 'true' : 'false' ?>"><?= e($categoryOption['name']) ?></button>
                <?php endforeach; ?>
            </nav>

            <?php /* Keep the existing category browser available to the shared grid controller. */ ?>
            <section class="adm-catbrowser adm-catbrowser-legacy" data-catbrowser hidden aria-hidden="true">
                <div class="adm-catcrumbs" data-catcrumbs></div>
                <div class="adm-catcols">
                    <?php for ($level = 0; $level < 3; $level++): ?>
                        <div class="adm-catcol" data-catcol="<?= $level ?>" hidden>
                            <input type="search" class="input input-sm adm-catsearch" data-catsearch placeholder="<?= e(trans('common.search')) ?>…" aria-label="<?= e(trans('common.search')) ?>">
                            <div class="adm-catlist" data-catlist></div>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>

            <div class="adm-list-heading">
                <div><span class="adm-section-kicker"><?= e(trans('products.admin_catalog')) ?></span><h3><?= e(trans('products.admin_catalog')) ?></h3></div>
                <p class="admin-hint"><?= e(trans('products.inline_hint')) ?></p>
            </div>

            <div class="adm-cards" data-grid>
                <?= $view->render('products::Admin._grid', [ 'products' => $products, 'payloads' => $payloads, 'cards' => $cards, 'mediaState' => $mediaState, 'chips' => $chips, 'finishSpecs' => $finishSpecs, 'covers' => $covers, 'galleries' => $galleries, 'members' => $members, 'reasons' => $reasons, 'categoryPaths' => $categoryPaths, 'mode' => $mode, 'locale' => $locale, ]) ?>
            </div>

            <nav class="adm-pager" data-grid-pager data-page="<?= (int) $grid['page'] ?>" data-pages="<?= (int) $grid['pages'] ?>" aria-label="<?= e(trans('products.admin_pagination')) ?>">
                <button type="button" class="btn btn-sm btn-secondary" data-pager="prev">&larr;</button>
                <span data-pager-label><?= (int) $grid['page'] ?> / <?= (int) $grid['pages'] ?></span>
                <button type="button" class="btn btn-sm btn-secondary" data-pager="next">&rarr;</button>
            </nav>
        </div>

        <aside class="adm-add-product-panel" aria-label="<?= e(trans('common.create_product')) ?>">
            <div class="adm-add-panel-heading">
                <span class="adm-add-panel-icon" aria-hidden="true">+</span>
                <div><h3><?= e(trans('common.create_product')) ?></h3><p><?= e(trans('products.wizard_intro')) ?></p></div>
            </div>
            <ol class="adm-add-steps">
                <?php foreach ([1 => 'basics', 2 => 'photos', 3 => 'look', 4 => 'publish'] as $step => $stepKey): ?>
                    <li class="<?= $step === 1 ? 'is-active' : '' ?>">
                        <span class="adm-add-step-number"><?= $step ?></span>
                        <span class="adm-add-step-copy"><strong><?= e(trans('products.wizard_step_' . $stepKey)) ?></strong><small><?= e(trans('products.wizard_step_' . $stepKey . '_hint')) ?></small></span>
                    </li>
                <?php endforeach; ?>
            </ol>
            <button type="button" class="btn btn-primary adm-add-panel-start" data-add-product-panel>+ <?= e(trans('products.wizard_start')) ?></button>
        </aside>
    </div>
</div>

<script type="application/json" id="category-tree-json"><?= json_encode($categoryTree, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script type="application/json" id="grid-state-json"><?= json_encode($gridState, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script type="application/json" id="feature-presets-json"><?= json_encode(array_reduce($presets, static function (array $carry, array $preset): array { $labels = []; $placeholders = []; foreach (($preset['translations'] ?? []) as $loc => $tr) { $labels[$loc] = (string) ($tr['label'] ?? ''); $placeholders[$loc] = (string) ($tr['placeholder'] ?? ''); } $carry[(int) $preset['id']] = ['icon' => (string) $preset['icon_key'], 'labels' => $labels, 'placeholders' => $placeholders]; return $carry; }, []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script type="application/json" id="feature-icons-json"><?= json_encode(array_reduce($icons, static function (array $carry, array $icon): array { $carry[$icon['key']] = ['label' => $icon['label'], 'svg' => $icon['svg']]; return $carry; }, []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script type="application/json" id="finish-catalog-json"><?= json_encode($finishCatalog ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
