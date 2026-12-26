<?php $view->layout('layouts.admin');
$flags = $flags ?? ['home_enabled' => false, 'section_visible' => false, 'popup_enabled' => false];
$cards = $cards ?? [];
$popup = $popup ?? null;
$popups = $popups ?? ($popup !== null ? [$popup] : []);
$toggle = static fn (string $flag, bool $value, string $label): string => '<form method="post" action="' . e(route('admin.home-promotions.toggles')) . '" class="inline-form hp-admin-toggle-form">'
    . csrf_field()
    . '<input type="hidden" name="flag" value="' . e($flag) . '">'
    . '<button type="submit" class="hp-admin-toggle ' . ($value ? 'is-on' : '') . '" aria-pressed="' . ($value ? 'true' : 'false') . '" aria-label="' . e($label . ': ' . trans($value ? 'home_promotions.on' : 'home_promotions.off')) . '">'
    . '<span class="hp-admin-toggle-track" aria-hidden="true"><span></span></span>'
    . '<span>' . e(trans($value ? 'home_promotions.on' : 'home_promotions.off')) . '</span>'
    . '</button>'
    . '</form>';
?>
<div class="hp-admin-page">
    <section class="hp-admin-panel hp-admin-section-panel" id="home-section" aria-labelledby="home-promotions-heading">
        <div class="hp-admin-panel-head">
            <div class="hp-admin-panel-heading">
                <span class="hp-admin-panel-number">01</span>
                <div>
                    <p class="hp-admin-kicker"><?= e(trans('home_promotions.section_eyebrow')) ?></p>
                    <h3 id="home-promotions-heading"><?= e(trans('home_promotions.home_section')) ?></h3>
                    <p><?= e(trans('home_promotions.home_section_hint')) ?></p>
                </div>
            </div>
            <div class="hp-admin-panel-actions">
                <a class="btn btn-primary hp-admin-add" href="<?= e(route('admin.home-promotions.cards.create')) ?>">
                    <span aria-hidden="true">＋</span><?= e(trans('home_promotions.add_card')) ?>
                </a>
                <?= $toggle('home_enabled', (bool) ($flags['home_enabled'] ?? false), trans('home_promotions.feature_enabled')) ?>
                <?= $toggle('section_visible', (bool) ($flags['section_visible'] ?? false), trans('home_promotions.section_visible')) ?>
            </div>
        </div>

        <div class="hp-admin-table-wrap">
            <table class="table hp-admin-table">
                <thead>
                    <tr>
                        <th><?= e(trans('common.image')) ?></th>
                        <th><?= e(trans('home_promotions.title')) ?></th>
                        <th><?= e(trans('home_promotions.target_type')) ?></th>
                        <th><?= e(trans('common.status')) ?></th>
                        <th><?= e(trans('home_promotions.sort_order')) ?></th>
                        <th><?= e(trans('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cards as $card): ?>
                    <?php $image = trim((string) ($card['image_path'] ?? '')); ?>
                    <tr>
                        <td>
                            <?php if ($image !== '' && asset_file_exists($image)): ?>
                                <img class="hp-admin-card-thumb" src="<?= e(asset($image)) ?>" alt="" width="52" height="78">
                            <?php else: ?>
                                <span class="hp-admin-empty-dash">—</span>
                            <?php endif; ?>
                        </td>
                        <td><strong class="hp-admin-card-title"><?= e((string) ($card['title'] ?? '')) ?></strong></td>
                        <td>
                            <?php if (($card['target_type'] ?? 'url') === 'product'): ?>
                                <span class="hp-admin-target"><?= e(trans('home_promotions.target_product')) ?> #<?= (int) ($card['target_id'] ?? 0) ?></span>
                            <?php else: ?>
                                <span class="hp-admin-target"><?= e((string) ($card['link_url'] ?? '—')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(route('admin.home-promotions.cards.toggle', ['id' => $card['id']])) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="hp-admin-status <?= (int) ($card['is_active'] ?? 0) === 1 ? 'is-active' : '' ?>">
                                    <?= (int) ($card['is_active'] ?? 0) === 1 ? e(trans('common.active')) : e(trans('common.inactive')) ?>
                                </button>
                            </form>
                        </td>
                        <td><?= (int) ($card['sort_order'] ?? 0) ?></td>
                        <td class="row-actions">
                            <a class="btn btn-sm btn-secondary" href="<?= e(route('admin.home-promotions.cards.edit', ['id' => $card['id']])) ?>"><?= e(trans('common.edit')) ?></a>
                            <form method="post" action="<?= e(route('admin.home-promotions.cards.delete', ['id' => $card['id']])) ?>" class="inline-form" onsubmit="return confirm('<?= e(trans('common.confirm_delete')) ?>');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><?= e(trans('common.delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($cards === []): ?>
                    <tr><td colspan="6" class="cell-empty"><div class="hp-admin-empty"><strong><?= e(trans('home_promotions.no_cards')) ?></strong><span><?= e(trans('home_promotions.home_section_hint')) ?></span></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="hp-admin-panel hp-admin-popup-panel" id="home-popup" aria-labelledby="home-popup-heading">
        <div class="hp-admin-panel-head">
            <div class="hp-admin-panel-heading">
                <span class="hp-admin-panel-number">02</span>
                <div>
                    <p class="hp-admin-kicker"><?= e(trans('home_promotions.popup_section')) ?></p>
                    <h3 id="home-popup-heading"><?= e(trans('home_promotions.popup_admin_title')) ?></h3>
                    <p><?= e(trans('home_promotions.popup_section_hint')) ?></p>
                </div>
            </div>
            <div class="hp-admin-panel-actions">
                <?= $toggle('popup_enabled', (bool) ($flags['popup_enabled'] ?? false), trans('home_promotions.popup_enabled')) ?>
                <a class="btn btn-secondary" href="<?= e(route('admin.home-promotions.popup.create')) ?>"><?= e(trans('home_promotions.create_popup')) ?></a>
            </div>
        </div>

        <?php if ($popups !== []): ?>
            <div class="hp-admin-table-wrap">
                <table class="table hp-admin-table">
                    <thead>
                        <tr>
                            <th><?= e(trans('common.image')) ?></th>
                            <th><?= e(trans('home_promotions.link_url')) ?></th>
                            <th><?= e(trans('common.status')) ?></th>
                            <th><?= e(trans('common.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($popups as $item): ?>
                        <?php
                        $image = trim((string) ($item['image_path'] ?? ''));
                        $url = trim((string) ($item['url'] ?? $item['link_url'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <?php if ($image !== '' && asset_file_exists($image)): ?>
                                    <img src="<?= e(asset($image)) ?>" alt="" width="192" height="108" style="object-fit:cover;border-radius:8px;max-width:100%">
                                <?php else: ?>
                                    <span class="hp-admin-empty-dash">—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="hp-admin-target"><?= e($url !== '' ? $url : '—') ?></span></td>
                            <td>
                                <form method="post" action="<?= e(route('admin.home-promotions.popup.toggle', ['id' => $item['id']])) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="hp-admin-status <?= (int) ($item['is_active'] ?? 0) === 1 ? 'is-active' : '' ?>">
                                        <?= (int) ($item['is_active'] ?? 0) === 1 ? e(trans('common.active')) : e(trans('common.inactive')) ?>
                                    </button>
                                </form>
                            </td>
                            <td class="row-actions">
                                <a class="btn btn-sm btn-secondary" href="<?= e(route('admin.home-promotions.popup.item_edit', ['id' => $item['id']])) ?>"><?= e(trans('common.edit')) ?></a>
                                <form method="post" action="<?= e(route('admin.home-promotions.popup.delete', ['id' => $item['id']])) ?>" class="inline-form" onsubmit="return confirm('<?= e(trans('common.confirm_delete')) ?>');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-danger"><?= e(trans('common.delete')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="hp-admin-popup-empty">
                <span class="hp-admin-popup-empty-icon" aria-hidden="true">▧</span>
                <div><strong><?= e(trans('home_promotions.no_popup')) ?></strong><p><?= e(trans('home_promotions.popup_section_hint')) ?></p></div>
                <a class="btn btn-secondary" href="<?= e(route('admin.home-promotions.popup.create')) ?>"><?= e(trans('home_promotions.create_popup')) ?></a>
            </div>
        <?php endif; ?>
    </section>
</div>
