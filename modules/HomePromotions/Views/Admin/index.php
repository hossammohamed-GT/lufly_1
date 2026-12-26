<?php $view->layout('layouts.admin');
$flags = $flags ?? ['home_enabled' => false, 'section_visible' => false, 'popup_enabled' => false];
$cards = $cards ?? [];
$popup = $popup ?? null;
$toggle = static fn (string $flag, bool $value, string $label): string => '<form method="post" action="' . e(route('admin.home-promotions.toggles')) . '" class="inline-form">'
    . csrf_field()
    . '<input type="hidden" name="flag" value="' . e($flag) . '">'
    . '<button type="submit" class="badge ' . ($value ? 'badge-active' : 'badge-draft') . '">' . e($label) . ': ' . e($value ? trans('home_promotions.on') : trans('home_promotions.off')) . '</button>'
    . '</form>';
?>
<div class="admin-toolbar">
    <div>
        <h2><?= e(trans('home_promotions.admin_title')) ?></h2>
        <p class="admin-hint"><?= e(trans('home_promotions.database_note')) ?></p>
    </div>
    <?= $view->component('button', ['label' => trans('home_promotions.add_card'), 'variant' => 'primary', 'href' => route('admin.home-promotions.cards.create')]) ?>
</div>

<section class="stack admin-form" aria-labelledby="home-promotions-heading">
    <div class="admin-toolbar">
        <div>
            <h2 id="home-promotions-heading"><?= e(trans('home_promotions.home_section')) ?></h2>
            <p class="admin-hint"><?= e(trans('home_promotions.home_section_hint')) ?></p>
        </div>
    </div>
    <div class="grid grid-2">
        <div class="field">
            <span class="field-label"><?= e(trans('home_promotions.feature_enabled')) ?></span>
            <?= $toggle('home_enabled', (bool) ($flags['home_enabled'] ?? false), trans('home_promotions.feature_enabled')) ?>
        </div>
        <div class="field">
            <span class="field-label"><?= e(trans('home_promotions.section_visible')) ?></span>
            <?= $toggle('section_visible', (bool) ($flags['section_visible'] ?? false), trans('home_promotions.section_visible')) ?>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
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
                            <img src="<?= e(asset($image)) ?>" alt="" width="64" height="96" style="object-fit:cover;border-radius:6px">
                        <?php else: ?>
                            <span class="cell-empty">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e((string) ($card['title'] ?? '')) ?></td>
                    <td>
                        <?php if (($card['target_type'] ?? 'url') === 'product'): ?>
                            <?= e(trans('home_promotions.target_product')) ?> #<?= (int) ($card['target_id'] ?? 0) ?>
                        <?php else: ?>
                            <?= e((string) ($card['link_url'] ?? '—')) ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="<?= e(route('admin.home-promotions.cards.toggle', ['id' => $card['id']])) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="badge <?= (int) ($card['is_active'] ?? 0) === 1 ? 'badge-active' : 'badge-draft' ?>">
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
                <tr><td colspan="6" class="cell-empty"><?= e(trans('home_promotions.no_cards')) ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="stack admin-form" aria-labelledby="home-popup-heading">
    <div class="admin-toolbar">
        <div>
            <h2 id="home-popup-heading"><?= e(trans('home_promotions.popup_section')) ?></h2>
            <p class="admin-hint"><?= e(trans('home_promotions.popup_section_hint')) ?></p>
        </div>
        <div class="row-actions">
            <?= $toggle('popup_enabled', (bool) ($flags['popup_enabled'] ?? false), trans('home_promotions.popup_enabled')) ?>
            <a class="btn btn-secondary" href="<?= e(route('admin.home-promotions.popup.edit')) ?>"><?= e($popup === null ? trans('home_promotions.create_popup') : trans('home_promotions.edit_popup')) ?></a>
        </div>
    </div>
    <?php if ($popup !== null): ?>
        <?php $popupDuration = (int) ($popup['duration_ms'] ?? config('home-promotions.popup.duration_ms', 7000)); ?>
        <p><strong><?= e((string) ($popup['title'] ?? '')) ?></strong> · <?= e(trans('home_promotions.delay_seconds')) ?>: <?= e((string) (((int) ($popup['delay_ms'] ?? 2500)) / 1000)) ?> · <?= e(trans('home_promotions.duration_seconds')) ?>: <?= e((string) ($popupDuration / 1000)) ?></p>
    <?php else: ?>
        <p class="cell-empty"><?= e(trans('home_promotions.no_popup')) ?></p>
    <?php endif; ?>
</section>
