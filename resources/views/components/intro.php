<?php
$introLogo = asset('images/logo.png');
$introParts = ['L', 'u', 'f', 'l2', 'y'];
?>
<section class="intro" id="intro-stage" role="presentation" aria-hidden="true">
    <canvas id="ink-canvas" aria-hidden="true"></canvas>
    <div id="logo-wrap" role="img" aria-label="Lufly">
        <?php foreach (['brand', 'diff'] as $layer): ?>
            <div class="logo-layer logo-layer-<?= e($layer) ?>">
                <?php foreach ($introParts as $index => $part): ?>
                    <img class="logo-part part-<?= e($part) ?>"
                         data-letter="<?= (int) $index ?>"
                         src="<?= e($introLogo) ?>"
                         alt=""
                         width="510"
                         height="325"
                         decoding="async">
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<div id="wipe-curtain" aria-hidden="true"></div>
