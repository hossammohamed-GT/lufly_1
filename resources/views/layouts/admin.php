<?php
$translator = $translator ?? null;
$locale = $translator instanceof \Core\Localization\Translator ? $translator->getLocale() : (string) config('localization.default', 'en');
$basePath = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
$direction = in_array($locale, ['ar', 'he', 'fa', 'ur'], true) ? 'rtl' : 'ltr';
$currentPath = trim((string) request()->path(), '/');
$productsAdmin = str_starts_with($currentPath, 'admin/products') && !str_starts_with($currentPath, 'admin/products/families');
$navItems = [
    ['href' => route('admin.dashboard'), 'label' => trans('common.dashboard'), 'active' => $currentPath === 'admin', 'icon' => 'dashboard'],
    ['href' => route('admin.products.index'), 'label' => trans('common.products'), 'active' => str_starts_with($currentPath, 'admin/products') && !str_starts_with($currentPath, 'admin/products/families'), 'icon' => 'products'],
    ['href' => route('admin.products.families'), 'label' => trans('products.families_title'), 'active' => str_starts_with($currentPath, 'admin/products/families'), 'icon' => 'families'],
    ['href' => route('admin.categories.index'), 'label' => trans('common.categories'), 'active' => str_starts_with($currentPath, 'admin/categories'), 'icon' => 'categories'],
    ['href' => route('admin.collections.index'), 'label' => trans('common.collections'), 'active' => str_starts_with($currentPath, 'admin/collections'), 'icon' => 'collections'],
    ['href' => route('admin.brands.index'), 'label' => trans('common.brands'), 'active' => str_starts_with($currentPath, 'admin/brands'), 'icon' => 'brands'],
    ['href' => route('admin.home-promotions.index'), 'label' => trans('home_promotions.admin_title'), 'active' => str_starts_with($currentPath, 'admin/home-promotions'), 'icon' => 'home-promotions'],
    ['href' => route('admin.settings.index'), 'label' => trans('common.settings'), 'active' => str_starts_with($currentPath, 'admin/settings'), 'icon' => 'settings'],
];
$adminNavIcons = [
    'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>',
    'products' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg>',
    'families' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M2 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2M14 13h2a5 5 0 0 1 5 5v2"/></svg>',
    'categories' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>',
    'collections' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'brands' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13 13 20a2 2 0 0 1-3 0l-7-7V4h9l8 8a1 1 0 0 1 0 1Z"/><circle cx="8" cy="8" r="1.5"/></svg>',
    'home-promotions' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 11 18-5v12L3 14v-3Z"/><path d="M11.6 16.8 13 21H7l-1.4-5.6M21 9v6"/></svg>',
    'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3A1.7 1.7 0 0 0 10 3v-.2h4V3a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/></svg>',
    'default' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/></svg>',
];
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($direction) ?>" data-theme="light" data-base="<?= e($basePath) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title>Lufly</title>
<link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
<script>try{var stored=localStorage.getItem("lufly-theme");var dark=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches;document.documentElement.setAttribute("data-theme",stored||(dark?"dark":"light"))}catch(error){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('frontend/design-system/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('frontend/admin/admin.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('frontend/admin/admin-nav-icons.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('frontend/admin/admin-refresh.css')) ?>">
<?php if (str_starts_with($currentPath, 'admin/home-promotions')): ?>
<link rel="stylesheet" href="<?= e(asset('frontend/admin/home-promotions.css')) ?>">
<?php endif; ?>
</head>
<body class="ds-app admin-body<?= $productsAdmin ? ' admin-products-page' : '' ?>"
      data-inline-save-label="<?= e(trans('common.save')) ?>"
      data-inline-cancel-label="<?= e(trans('common.cancel')) ?>">
<?php
$brandName = preg_replace('/\s+Platform$/i', '', (string) $appName) ?: (string) $appName;
$navIcons = [
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>',
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg>',
    '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><circle cx="8" cy="16" r="3"/><circle cx="16" cy="16" r="3"/></svg>',
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>',
    '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13 13 20a2 2 0 0 1-3 0l-7-7V4h9l8 8a1 1 0 0 1 0 1Z"/><circle cx="8" cy="8" r="1.5"/></svg>',
];
?>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar>
        <a class="admin-brand" href="<?= e(route('admin.dashboard')) ?>" aria-label="<?= e($appName) ?>">
            <span class="admin-brand-mark" aria-hidden="true">L</span>
            <span class="admin-brand-copy"><strong><?= e($brandName) ?></strong><small>Platform</small></span>
        </a>
        <div class="admin-sidebar-label"><?= e(trans('common.workspace')) ?></div>
        <nav class="admin-nav" aria-label="<?= e(trans('nav.menu')) ?>">
            <?php foreach ($navItems as $item): ?>
                <a href="<?= e($item['href']) ?>"<?= $item['active'] ? ' class="is-active" aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true"><?= $adminNavIcons[$item['icon']] ?? $adminNavIcons['default'] ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-foot"><span class="admin-sidebar-status"></span><span><?= e(trans('common.products')) ?> · <?= e(trans('common.categories')) ?></span></div>
    </aside>
    <button type="button" class="admin-sidebar-backdrop" data-admin-menu-close hidden aria-label="<?= e(trans('nav.close')) ?>"></button>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-heading">
                <button type="button" class="admin-menu-toggle" data-admin-menu-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="<?= e(trans('nav.menu')) ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div><span class="admin-topbar-kicker">Lufly</span><h1 class="admin-title"><?= e($title ?? '') ?></h1></div>
            </div>
            <div class="admin-topbar-actions">
                <?= $view->renderFile($view->resolvePath('components.theme-switcher'), []) ?>
                <a class="btn btn-ghost admin-topbar-link" href="<?= e(route('home')) ?>"><?= e(trans('common.view_site')) ?><span aria-hidden="true">↗</span></a>
                <a class="btn btn-ghost admin-topbar-link admin-topbar-password" href="<?= e(route('admin.password.edit')) ?>"><?= e(trans('common.change_password')) ?></a>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form admin-logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost admin-topbar-link"><?= e(trans('auth.logout')) ?><span aria-hidden="true">→</span></button>
                </form>
            </div>
        </header>
        <main class="admin-content" id="admin-content">
            <?= $view->renderFile($view->resolvePath('components.alert'), []) ?>
            <?= $content ?>
        </main>
    </div>
</div>

<div class="adm-loading-screen" data-admin-loading hidden role="status" aria-live="polite" aria-atomic="true" tabindex="-1"
     data-saving-title="<?= e(trans('common.saving')) ?>"
     data-saving-note="<?= e(trans('common.saving_note')) ?>"
     data-loading-title="<?= e(trans('common.loading')) ?>"
     data-loading-note="<?= e(trans('common.loading_note')) ?>">
    <div class="adm-loading-card">
        <span class="adm-loading-spinner" aria-hidden="true"></span>
        <strong data-admin-loading-title><?= e(trans('common.saving')) ?></strong>
        <p data-admin-loading-note><?= e(trans('common.saving_note')) ?></p>
    </div>
</div>

<?php  ?>
<div class="adm-lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="<?= e(trans('products.images_title')) ?>">
    <div class="adm-lightbox-backdrop" data-lightbox-close></div>
    <figure class="adm-lightbox-box">
        <button type="button" class="adm-lightbox-nav adm-lightbox-nav--prev" data-lightbox-prev hidden
                aria-label="<?= e(trans('products.carousel_prev')) ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <img class="adm-lightbox-img" data-lightbox-img alt="">
        <button type="button" class="adm-lightbox-nav adm-lightbox-nav--next" data-lightbox-next hidden
                aria-label="<?= e(trans('products.carousel_next')) ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </button>
        <figcaption class="adm-lightbox-caption"><span data-lightbox-caption></span> <span class="adm-lightbox-counter" data-lightbox-counter></span></figcaption>
        <div class="adm-lightbox-tools">
            <label class="adm-lightbox-section">
                <span><?= e(trans('products.lightbox_section')) ?></span>
                <select class="input input-sm" data-lightbox-section>
                    <option value="photos"><?= e(trans('products.section_photos')) ?></option>
                    <option value="drawings"><?= e(trans('products.section_drawings')) ?></option>
                    <option value="situ"><?= e(trans('products.section_situ')) ?></option>
                </select>
            </label>
            <span class="adm-lightbox-actions">
                <button type="button" class="btn btn-sm btn-secondary" data-lightbox-primary>★ <?= e(trans('products.media_set_main')) ?></button>
                <button type="button" class="btn btn-sm btn-secondary" data-lightbox-replace><?= e(trans('products.media_replace')) ?></button>
                <button type="button" class="btn btn-sm btn-danger" data-lightbox-delete><?= e(trans('common.delete')) ?></button>
                <button type="button" class="btn btn-sm btn-ghost" data-lightbox-close><?= e(trans('common.close')) ?></button>
            </span>
        </div>
    </figure>
</div>

<?php  ?>
<div class="adm-chooser" data-type-chooser hidden role="dialog" aria-modal="true" aria-label="<?= e(trans('products.pick_type_title')) ?>">
    <div class="adm-chooser-backdrop" data-type-cancel></div>
    <div class="adm-chooser-box">
        <h3><?= e(trans('products.pick_type_title')) ?></h3>
        <p class="field-help"><?= e(trans('products.pick_type_hint')) ?></p>
        <div class="adm-chooser-grid">
            <button type="button" class="adm-chooser-card" data-type-choice="photos">
                <strong><?= e(trans('products.section_photos')) ?></strong>
                <span><?= e(trans('products.section_photos_hint')) ?></span>
            </button>
            <button type="button" class="adm-chooser-card" data-type-choice="drawings">
                <strong><?= e(trans('products.section_drawings')) ?></strong>
                <span><?= e(trans('products.section_drawings_hint')) ?></span>
            </button>
            <button type="button" class="adm-chooser-card" data-type-choice="situ">
                <strong><?= e(trans('products.section_situ')) ?></strong>
                <span><?= e(trans('products.section_situ_hint')) ?></span>
            </button>
        </div>
        <div class="form-actions">
            <button type="button" class="btn btn-sm btn-ghost" data-type-cancel><?= e(trans('common.cancel')) ?></button>
        </div>
    </div>
</div>

<?php  ?>
<div class="adm-catpop" data-catpop hidden role="dialog" aria-label="<?= e(trans('products.choose_category')) ?>">
    <div class="adm-catpop-head">
        <strong><?= e(trans('products.choose_category')) ?></strong>
        <button type="button" class="btn btn-sm btn-ghost" data-catpop-close>×</button>
    </div>
    <div class="adm-catpop-crumbs" data-catpop-crumbs></div>
    <div class="adm-catpop-list" data-catpop-list></div>
    <div class="adm-catpop-foot">
        <button type="button" class="btn btn-sm btn-secondary" data-catpop-clear><?= e(trans('products.category_none')) ?></button>
        <button type="button" class="btn btn-sm btn-ghost" data-catpop-close><?= e(trans('common.cancel')) ?></button>
    </div>
</div>

<?php  ?>
<div class="adm-featpop" data-featpop hidden role="dialog" aria-label="<?= e(trans('products.feature_pick_title')) ?>"
     data-preset-placeholder="<?= e(trans('products.feature_pick_placeholder')) ?>">
    <div class="adm-featpop-head">
        <strong><?= e(trans('products.feature_pick_title')) ?></strong>
        <button type="button" class="btn btn-sm btn-ghost" data-featpop-close>×</button>
    </div>
    <div class="adm-featpop-body">
        <label class="field"><span class="field-label"><?= e(trans('products.feature_preset')) ?></span>
            <span class="icon-select-wrap">
                <select class="input" data-featpop-preset></select>
                <span class="icon-preview" data-featpop-icon></span>
            </span></label>
        <label class="field"><span class="field-label"><?= e(trans('products.feature_value')) ?></span>
            <input class="input" type="text" maxlength="255" data-featpop-value></label>
    </div>
    <div class="adm-featpop-foot">
        <button type="button" class="btn btn-sm btn-danger" data-featpop-delete><?= e(trans('common.delete')) ?></button>
        <span class="adm-featpop-spacer"></span>
        <button type="button" class="btn btn-sm btn-ghost" data-featpop-close><?= e(trans('common.cancel')) ?></button>
        <button type="button" class="btn btn-sm btn-secondary" data-featpop-save><?= e(trans('common.save')) ?></button>
    </div>
</div>

<?php  ?>
<div class="adm-finishpop" data-finishpop hidden role="dialog" aria-label="<?= e(trans('products.finish_picker')) ?>">
    <div class="adm-finishpop-head">
        <strong><?= e(trans('products.finish_picker')) ?></strong>
        <button type="button" class="btn btn-sm btn-ghost" data-finishpop-close>×</button>
    </div>
    <div class="adm-finishpop-list" data-finishpop-list></div>
    <div class="adm-finishpop-foot">
        <button type="button" class="btn btn-sm btn-ghost" data-finishpop-clear><?= e(trans('common.remove')) ?></button>
        <span class="adm-finishpop-spacer"></span>
        <button type="button" class="btn btn-sm btn-ghost" data-finishpop-close><?= e(trans('common.cancel')) ?></button>
        <button type="button" class="btn btn-sm btn-secondary" data-finishpop-save><?= e(trans('common.save')) ?></button>
    </div>
</div>

<?php  ?>
<div class="adm-editor-modal" data-editor-modal hidden role="dialog" aria-modal="true" aria-label="<?= e(trans('products.expand_editor')) ?>">
    <div class="adm-editor-backdrop" data-editor-close></div>
    <div class="adm-editor-panel">
        <div class="adm-editor-head">
            <strong class="adm-editor-title" data-editor-title><?= e(trans('products.expand_editor')) ?></strong>
            <button type="button" class="btn btn-sm btn-ghost" data-editor-close aria-label="<?= e(trans('common.close')) ?>">×</button>
        </div>
        <div class="adm-editor-body" data-editor-body></div>
    </div>
</div>

<?php  ?>
<div class="adm-wizard" data-wizard hidden role="dialog" aria-modal="true" aria-label="<?= e(trans('common.create_product')) ?>"
     data-msg-name-required="<?= e(trans('products.wizard_name_required')) ?>"
     data-msg-created="<?= e(trans('products.wizard_created')) ?>"
     data-preset-placeholder="<?= e(trans('products.feature_pick_placeholder')) ?>"
     data-value-label="<?= e(trans('products.feature_value')) ?>">
    <div class="adm-wizard-backdrop" data-wizard-close></div>
    <div class="adm-wizard-panel">
        <div class="adm-wizard-head">
            <strong><?= e(trans('common.create_product')) ?></strong>
            <button type="button" class="btn btn-sm btn-ghost" data-wizard-close aria-label="<?= e(trans('common.close')) ?>">×</button>
        </div>
        <p class="adm-wizard-intro"><?= e(trans('products.wizard_intro')) ?></p>
        <ol class="adm-wizard-steps">
            <li data-wizard-step-label="1" class="is-active"><span class="adm-wizard-step-number">1</span><span class="adm-wizard-step-copy"><strong><?= e(trans('products.wizard_step_basics')) ?></strong><small><?= e(trans('products.wizard_step_basics_hint')) ?></small></span></li>
            <li data-wizard-step-label="2"><span class="adm-wizard-step-number">2</span><span class="adm-wizard-step-copy"><strong><?= e(trans('products.wizard_step_photos')) ?></strong><small><?= e(trans('products.wizard_step_photos_hint')) ?></small></span></li>
            <li data-wizard-step-label="3"><span class="adm-wizard-step-number">3</span><span class="adm-wizard-step-copy"><strong><?= e(trans('products.wizard_step_look')) ?></strong><small><?= e(trans('products.wizard_step_look_hint')) ?></small></span></li>
            <li data-wizard-step-label="4"><span class="adm-wizard-step-number">4</span><span class="adm-wizard-step-copy"><strong><?= e(trans('products.wizard_step_publish')) ?></strong><small><?= e(trans('products.wizard_step_publish_hint')) ?></small></span></li>
        </ol>
        <div class="adm-wizard-body">
            <section data-wizard-panel="1">
                <label class="field"><span class="field-label"><?= e(trans('products.wizard_name')) ?> *</span>
                    <input class="input" type="text" maxlength="255" data-wizard-name="en" placeholder="<?= e(trans('products.wizard_name_hint')) ?>"></label>
                <details class="adm-wizard-more">
                    <summary><?= e(trans('products.wizard_name_languages')) ?></summary>
                    <label class="field"><span class="field-label">TR</span>
                        <input class="input" type="text" maxlength="255" data-wizard-name="tr"></label>
                    <label class="field"><span class="field-label">CS</span>
                        <input class="input" type="text" maxlength="255" data-wizard-name="cs"></label>
                </details>
                <div class="adm-wizard-grid">
                    <label class="field"><span class="field-label"><?= e(trans('products.wizard_code')) ?></span>
                        <input class="input" type="text" maxlength="100" data-wizard-code placeholder="<?= e(trans('products.wizard_code_hint')) ?>"></label>
                    <label class="field"><span class="field-label"><?= e(trans('common.price')) ?></span>
                        <input class="input" type="number" min="0" step="any" data-wizard-price></label>
                </div>
                <div class="field"><span class="field-label"><?= e(trans('common.category')) ?></span>
                    <button type="button" class="input adm-catbtn is-empty" data-cat-picker data-wizard-category data-category-id="0"
                            title="<?= e(trans('products.choose_category')) ?>">
                        <span data-cat-label><?= e(trans('products.choose_category')) ?></span>
                        <span class="adm-catbtn-caret">▾</span>
                    </button>
                    <p class="field-help"><?= e(trans('products.wizard_category_hint')) ?></p>
                </div>
            </section>
            <section data-wizard-panel="2" hidden>
                <div class="adm-wizard-zone">
                    <div class="adm-wizard-zone-head">
                        <strong><?= e(trans('products.section_photos')) ?></strong>
                        <button type="button" class="btn btn-sm btn-secondary" data-wizard-upload="photos"><?= e(trans('products.media_add')) ?></button>
                    </div>
                    <p class="field-help"><?= e(trans('products.section_photos_hint')) ?></p>
                    <div class="adm-wizard-thumbs" data-wizard-thumbs="photos"></div>
                </div>
                <div class="adm-wizard-zone">
                    <div class="adm-wizard-zone-head">
                        <strong><?= e(trans('products.section_drawings')) ?></strong>
                        <button type="button" class="btn btn-sm btn-secondary" data-wizard-upload="drawings"><?= e(trans('products.media_add')) ?></button>
                    </div>
                    <p class="field-help"><?= e(trans('products.section_drawings_hint')) ?></p>
                    <div class="adm-wizard-thumbs" data-wizard-thumbs="drawings"></div>
                </div>
                <p class="field-help"><?= e(trans('products.wizard_photos_optional')) ?></p>
            </section>
            <section data-wizard-panel="3" hidden>
                <div class="field"><span class="field-label"><?= e(trans('products.finish_picker')) ?></span>
                    <div class="adm-wizard-finishes" data-wizard-finishes></div>
                </div>
                <div class="field"><span class="field-label"><?= e(trans('products.section_features')) ?></span>
                    <div data-wizard-features></div>
                    <button type="button" class="btn btn-sm btn-ghost" data-wizard-feature-add>+ <?= e(trans('products.feature_add')) ?></button>
                    <p class="field-help"><?= e(trans('products.wizard_features_hint')) ?></p>
                </div>
            </section>
            <section data-wizard-panel="4" hidden>
                <div class="adm-wizard-summary" data-wizard-summary></div>
                <div class="adm-wizard-publish">
                    <label class="adm-wizard-choice">
                        <input type="radio" name="wizard_publish" value="active" data-wizard-publish checked>
                        <span><strong><?= e(trans('products.wizard_publish_show')) ?></strong><small><?= e(trans('products.wizard_publish_show_hint')) ?></small></span>
                    </label>
                    <label class="adm-wizard-choice">
                        <input type="radio" name="wizard_publish" value="draft" data-wizard-publish>
                        <span><strong><?= e(trans('products.wizard_publish_draft')) ?></strong><small><?= e(trans('products.wizard_publish_draft_hint')) ?></small></span>
                    </label>
                </div>
                <p class="field-help"><?= e(trans('products.wizard_finish_hint')) ?></p>
            </section>
        </div>
        <p class="adm-wizard-error" data-wizard-error hidden></p>
        <div class="adm-wizard-foot">
            <button type="button" class="btn btn-sm btn-ghost" data-wizard-back hidden><?= e(trans('products.wizard_back')) ?></button>
            <span class="adm-wizard-spacer"></span>
            <button type="button" class="btn btn-sm btn-ghost" data-wizard-close><?= e(trans('common.cancel')) ?></button>
            <button type="button" class="btn btn-sm btn-secondary" data-wizard-next><?= e(trans('products.wizard_next')) ?></button>
            <button type="button" class="btn btn-sm btn-secondary" data-wizard-finish hidden><?= e(trans('products.wizard_finish')) ?></button>
        </div>
    </div>
</div>

<script src="<?= e(asset('frontend/js/app.js')) ?>"></script>
<script src="<?= e(asset('frontend/admin/admin.js')) ?>"></script>
<script src="<?= e(asset('frontend/admin/admin-shell.js')) ?>"></script>
<script src="<?= e(asset('frontend/admin/products-refresh.js')) ?>"></script>
</body>
</html>
