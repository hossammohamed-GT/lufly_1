<?php
$name = $props['name'] ?? '';
$label = $props['label'] ?? '';
$type = $props['type'] ?? 'text';
$value = $props['value'] ?? old($name, '');
$placeholder = $props['placeholder'] ?? '';
$required = !empty($props['required']);
$error = $props['error'] ?? null;
$min = $props['min'] ?? null;
$max = $props['max'] ?? null;
$step = $props['step'] ?? null;
$hint = (string) ($props['hint'] ?? '');
?>
<div class="field">
    <?php if ($label !== ''): ?>
        <label class="field-label" for="input-<?= e($name) ?>"><?= e($label) ?><?= $required ? ' *' : '' ?></label>
    <?php endif; ?>
    <input class="input<?= $error ? ' is-invalid' : '' ?>"
           id="input-<?= e($name) ?>"
           type="<?= e($type) ?>"
           name="<?= e($name) ?>"
           value="<?= e($value) ?>"
           placeholder="<?= e($placeholder) ?>"
           <?php if ($min !== null): ?>min="<?= e($min) ?>"<?php endif; ?>
           <?php if ($max !== null): ?>max="<?= e($max) ?>"<?php endif; ?>
           <?php if ($step !== null): ?>step="<?= e($step) ?>"<?php endif; ?>
           <?php if ($hint !== ''): ?>aria-describedby="input-<?= e($name) ?>-hint"<?php endif; ?>
           <?= $required ? 'required' : '' ?>>
    <?php if ($hint !== ''): ?><p class="field-hint" id="input-<?= e($name) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
</div>
