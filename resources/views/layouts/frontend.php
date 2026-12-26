<?php $translator = $translator ?? null; $locale = $translator instanceof \Core\Localization\Translator ? $translator->getLocale() : (string) config('localization.default', 'en'); $basePath = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/'); $direction = in_array($locale, ['ar', 'he', 'fa', 'ur'], true) ? 'rtl' : 'ltr'; $view->pushStyle('frontend/components/loader/loader.css'); $view->pushScript('frontend/components/loader/loader.js'); $currentPath = trim((string) request()->path(), '/'); $pathSegments = $currentPath === '' ? [] : explode('/', $currentPath); $homeLocales = ['en', 'tr', 'cs', $locale, (string) config('localization.default', 'en')]; foreach ((array) config('localization.supported', []) as $supportedLocale) { $code = is_array($supportedLocale) ? (string) ($supportedLocale['code'] ?? '') : (string) $supportedLocale; if ($code !== '') { $homeLocales[] = $code; } } $isHomePage = $pathSegments === [] || (count($pathSegments) === 1 && in_array($pathSegments[0], $homeLocales, true)); if ($isHomePage) { $view->pushStyle('frontend/components/intro/intro.css'); $view->pushScript('frontend/components/intro/intro.js'); } $navbar = $translator !== null ? $view->renderFile($view->resolvePath('components.navbar'), []) : ''; $announcement = $translator !== null ? $view->renderFile($view->resolvePath('components.announcement'), ['translator' => $translator]) : ''; $homePopup = $translator !== null ? $view->renderFile($view->resolvePath('components.home-popup'), ['translator' => $translator]) : ''; $hotline = $translator !== null ? $view->renderFile($view->resolvePath('components.hotline'), ['translator' => $translator]) : ''; $assistantChat = $translator !== null && feature('ai', true) && (bool) config('assistant.enabled', true) && $view->exists('assistant::partials.widget') ? $view->renderFile($view->resolvePath('assistant::partials.widget'), []) : ''; $styles = $view->styles(); $deferredStyles = $view->deferredStyles(); $scripts = $view->scripts(); $preloads = $view->preloads(); $externalOrigins = []; foreach ($styles as $style) { $scheme = parse_url($style, PHP_URL_SCHEME); $host = parse_url($style, PHP_URL_HOST); if (is_string($scheme) && $scheme !== '' && is_string($host) && $host !== '') { $externalOrigins[$scheme . '://' . $host] = true; } } ?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($direction) ?>" data-theme="light" data-base="<?= e($basePath) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php  ?>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('images/logo.png')) ?>">
<script>try{var stored=localStorage.getItem("lufly-theme");var dark=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches;document.documentElement.setAttribute("data-theme",stored||(dark?"dark":"light"))}catch(error){}</script>
<?php if ($isHomePage): ?>
<script>try{var introSeen=window.sessionStorage.getItem("lufly-intro-seen")==="1";var introReduced=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches;if(!introSeen&&!introReduced){document.documentElement.classList.add("has-intro");window.sessionStorage.setItem("lufly-intro-seen","1");try{window.localStorage.setItem("lufly-loader-seen","1")}catch(e2){}}}catch(error){}</script>
<?php endif; ?>
<?= $view->renderFile($view->resolvePath('components.seo'), ['seo' => $seo ?? null, 'title' => $title ?? null, 'status' => $status ?? null]) ?>
<?php
 $analytics = (array) config('seo.analytics', []); $ga4 = trim((string) ($analytics['ga4'] ?? '')); $gtm = trim((string) ($analytics['gtm'] ?? '')); $clarity = trim((string) ($analytics['clarity'] ?? '')); ?>
<?php if ($gtm !== ''): ?>

<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtm) ?>');</script>
<?php endif; ?>
<?php if ($ga4 !== ''): ?>

<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga4) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($ga4) ?>',{anonymize_ip:true});</script>
<?php endif; ?>
<?php if ($clarity !== ''): ?>

<script>(function(){var run=function(){(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","<?= e($clarity) ?>");};if(window.requestIdleCallback){window.requestIdleCallback(run,{timeout:4000});}else{window.setTimeout(run,3500);}})();</script>
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<?php  ?>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"></noscript>
<?php foreach (array_keys($externalOrigins) as $origin): ?>
<link rel="preconnect" href="<?= e($origin) ?>" crossorigin>
<?php endforeach; ?>
<?php foreach ($preloads as $preload): ?>
<link rel="preload" href="<?= e($preload['href']) ?>"<?php foreach ($preload['attributes'] as $name => $value): ?> <?= e($name) ?>="<?= e($value) ?>"<?php endforeach; ?>>
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('frontend/design-system/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('frontend/css/app.css')) ?>">
<?php foreach ($styles as $style): ?>
<?php if (preg_match('#^https?://#i', $style) === 1): ?>
<?php  ?>
<link rel="stylesheet" href="<?= e($style) ?>" media="print" onload="this.media='all'" crossorigin="anonymous" referrerpolicy="no-referrer">
<noscript><link rel="stylesheet" href="<?= e($style) ?>" crossorigin="anonymous" referrerpolicy="no-referrer"></noscript>
<?php else: ?>
<link rel="stylesheet" href="<?= e(asset($style)) ?>">
<?php endif; ?>
<?php endforeach; ?>
<?php  ?>
<?php foreach ($deferredStyles as $style): ?>
<link rel="stylesheet" href="<?= e(asset($style)) ?>" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="<?= e(asset($style)) ?>"></noscript>
<?php endforeach; ?>
</head>
<body class="ds-app aquatic-stage ld-loading">
<?php if ($gtm !== ''): ?>

<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($gtm) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<?php endif; ?>
<?= $view->renderFile($view->resolvePath('components.loader'), ['translator' => $translator]) ?>
<?php if ($isHomePage): ?>
<?= $view->renderFile($view->resolvePath('components.intro'), []) ?>
<?php endif; ?>
<?= $announcement ?>
<?= $homePopup ?>
<?= $hotline ?>
<a class="skip-link" href="#main"><?= e(trans('common.skip_to_content')) ?></a>
<?= $navbar ?>
<main class="ds-main" id="main">
<?= $view->renderFile($view->resolvePath('components.alert'), []) ?>
<?= $content ?>
</main>
<?php if ($translator !== null): ?>
<?= $view->renderFile($view->resolvePath('components.footer'), []) ?>
<?php endif; ?>
<?= $view->renderFile($view->resolvePath('components.favorite-mail-prompt'), []) ?>
<?= $assistantChat ?>
<script defer src="<?= e(asset('frontend/js/app.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
<script defer<?= str_ends_with((string) $script, 'home.js') ? ' type="module"' : '' ?> src="<?= e(asset($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
