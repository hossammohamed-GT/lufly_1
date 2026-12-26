<?php

declare(strict_types=1);

/** @var Core\View\View $view */
$view->pushStyle('frontend/home/agents-map/agents-map.css');
$view->pushScript('frontend/vendor/three/three.min.js');
$view->pushScript('frontend/vendor/topojson/topojson-client.min.js');
$view->pushScript('frontend/home/agents-map/agents-map.js');

$network = (array) config('home-agents', []);
$factory = (array) ($network['factory'] ?? []);
$agents = (array) ($network['agents'] ?? []);
$deliveredMarkets = (array) ($network['delivered_markets'] ?? []);
$routesConfig = (array) config('home-routes', []);

$agentPoints = [];
foreach ($agents as $key => $point) {
    if (is_array($point)) {
        $point['type'] = 'agent';
        $agentPoints[$key] = $point;
    }
}
foreach ($deliveredMarkets as $key => $point) {
    if (is_array($point)) {
        $point['type'] = 'delivered';
        $agentPoints[$key] = $point;
    }
}

$getCountryName = static function (string $key, array $point): string {
    if (!empty($point['country_name'])) {
        return (string) $point['country_name'];
    }
    $country = (string) ($point['country'] ?? $key);
    $transKey = 'home.agents_country_' . $country;
    $translated = trans($transKey);
    if ($translated !== $transKey) {
        return $translated;
    }
    return ucwords(str_replace(['_', '-'], ' ', $country));
};

$getMapLabel = static function (string $key, array $point) use ($getCountryName): string {
    if (!empty($point['label'])) {
        return (string) $point['label'];
    }
    /* A point may pin its label to a translation key instead of a literal, so
       the factory country keeps the "LUFLY Factory · <country>" wording in every
       language while still being the country that owns the marker. */
    if (!empty($point['label_trans'])) {
        $labelKey = (string) $point['label_trans'];
        $translatedLabel = trans($labelKey);
        if ($translatedLabel !== $labelKey) {
            return $translatedLabel;
        }
    }
    $country = (string) ($point['country'] ?? $key);
    $transKey = 'home.agents_map_label_' . $country;
    $translated = trans($transKey);
    if ($translated !== $transKey) {
        return $translated;
    }
    return $getCountryName($key, $point);
};

$getCoordinate = static function (array $point, string $axis, float $default): float {
    $value = (float) ($point[$axis] ?? $default);
    $min = $axis === 'latitude' ? -85.0 : -180.0;
    $max = $axis === 'latitude' ? 85.0 : 180.0;

    return max($min, min($max, $value));
};
$factoryCoordinates = [
    'latitude' => $getCoordinate($factory, 'latitude', 37.0662),
    'longitude' => $getCoordinate($factory, 'longitude', 37.3833),
];

/* The country that hosts the factory keeps its own card and starts the route fan. */
$hasFactoryHub = isset($agentPoints['turkey']);

/* Open the map on the factory's own country instead of whichever entry
   happens to come first in the config. */
$firstAgent = $hasFactoryHub ? 'turkey' : (string) array_key_first($agentPoints);
$hubKeys = [];
foreach ($agentPoints as $key => $point) {
    if (!empty($point['hub']) || !empty($point['routes_origin'])) {
        $hubKeys[$key] = true;
    }
}

$routeOrigins = [];
$routeDealers = [];
$routeCities = [];
$globeRoutes = [];
foreach (($routesConfig['origins'] ?? []) as $originKey => $origin) {
    $originKey = (string) $originKey;
    foreach ((array) ($origin['routes'] ?? []) as $toKey => $route) {
        $toKey = (string) $toKey;
        $routeOrigins[$toKey] = $originKey;
        if (!empty($route['is_dealer'])) {
            $routeDealers[$toKey] = true;
        }
        if (!empty($route['city'])) {
            $routeCities[$toKey] = (string) $route['city'];
        }
        $globeRoutes[] = [
            'from' => $originKey,
            'to' => $toKey,
            'curve_bend' => (float) ($route['curve_bend'] ?? 0),
            'style' => (string) ($route['style'] ?? 'europe'),
        ];
    }
}
$isoByKey = [
    'turkey' => '792', 'czechia' => '203', 'egypt' => '818', 'uae' => '784',
    'saudi_arabia' => '682', 'oman' => '512', 'qatar' => '634', 'bahrain' => '048',
    'jordan' => '400', 'kuwait' => '414', 'libya' => '434', 'morocco' => '504',
    'algeria' => '012', 'poland' => '616', 'italy' => '380', 'spain' => '724',
];
$flagCodeByKey = [
    'turkey' => 'tr', 'czechia' => 'cz', 'egypt' => 'eg', 'uae' => 'ae',
    'saudi_arabia' => 'sa', 'oman' => 'om', 'qatar' => 'qa', 'bahrain' => 'bh',
    'jordan' => 'jo', 'kuwait' => 'kw', 'libya' => 'ly', 'morocco' => 'ma',
    'algeria' => 'dz', 'poland' => 'pl', 'italy' => 'it', 'spain' => 'es',
];
$flagUrlByKey = [];
foreach ($flagCodeByKey as $flagKey => $flagCode) {
    $flagUrlByKey[$flagKey] = asset('frontend/vendor/earth/flags/' . $flagCode . '.svg');
}

$globeAgents = [];
foreach ($agentPoints as $key => $point) {
    $pinType = (string) ($point['type'] ?? 'agent');
    $isFactoryHub = $hasFactoryHub && $key === 'turkey';
    $isHub = isset($hubKeys[$key]);
    $isDealer = !empty($routeDealers[$key]) || !empty($point['is_dealer']);
    $name = trim((string) ($point['name'] ?? ''));
    if ($name === '') {
        $name = $pinType === 'delivered'
            ? ($point['project'] ?? trans('home.agents_delivered_default'))
            : trans('home.agents_name_default');
    }
    $city = trim((string) ($point['city'] ?? ''));
    if ($city === '' && isset($routeCities[$key])) {
        $city = $routeCities[$key];
    }
    $type = $isFactoryHub ? 'factory' : ($isHub ? 'hub' : ($isDealer ? 'dealer' : ($pinType === 'delivered' ? 'delivered' : 'market')));
    $marker = ($isFactoryHub || $isHub) ? 'gold_hub' : (in_array($key, ['egypt', 'uae'], true) ? 'green' : 'blue');
    $globeAgents[] = [
        'key' => (string) $key,
        'name' => $name,
        'country' => $getCountryName($key, $point),
        'label' => $getMapLabel($key, $point),
        'city' => $city,
        'latitude' => $getCoordinate($point, 'latitude', 0),
        'longitude' => $getCoordinate($point, 'longitude', 0),
        'phone' => trim((string) ($point['phone'] ?? '')),
        'email' => trim((string) ($point['email'] ?? '')),
        'contact_person' => trim((string) ($point['contact_person'] ?? '')),
        'marker' => $marker,
        'type' => $type,
        'is_dealer' => $isDealer,
        'origin' => $routeOrigins[$key] ?? null,
        'iso' => $isoByKey[$key] ?? '',
    ];
}
$globeJson = json_encode(
    ['agents' => $globeAgents, 'routes' => $globeRoutes],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
if ($globeJson === false) {
    $globeJson = '{"agents":[],"routes":[]}';
}
$worldAtlasUrl = asset('frontend/vendor/world-atlas/countries-110m.json');
$earthTextureUrl = asset('frontend/vendor/earth/earth-no-clouds.jpg');
?>
<?php if ($agentPoints !== []): ?>
<section class="agents-map-section agents-globe-section scroll-section" id="global-agents" aria-labelledby="agents-map-title" data-agents-globe data-selected="<?= e($firstAgent) ?>" data-world-atlas="<?= e($worldAtlasUrl) ?>" data-earth-texture="<?= e($earthTextureUrl) ?>" data-map-reset-label="<?= e(trans('home.agents_map_reset')) ?>" data-map-loading="<?= e(trans('home.agents_map_loading')) ?>" data-map-error="<?= e(trans('home.agents_map_error')) ?>">
    <div class="container">
        <header class="agents-map-heading scroll-reveal">
            <div class="agents-map-heading-copy">
                <span class="section-tag"><?= e(trans('home.agents_tag')) ?></span>
                <h2 class="section-title" id="agents-map-title"><?= e(trans('home.agents_title_start')) ?><span class="agents-title-accent"><?= e(trans('home.agents_title_accent')) ?></span></h2>
                <p class="agents-map-intro"><?= e(trans('home.agents_desc')) ?></p>
            </div>
            <div class="agents-globe-header-controls">
                <div class="agents-globe-modes" role="tablist" aria-label="<?= e(trans('home.agents_map_title')) ?>">
                    <button type="button" class="mode-btn active" id="mode-factory-btn" data-globe-mode="factory" role="tab" aria-selected="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 20h20"/><path d="M4 20V8l5 4V8l5 4V4h6v16"/></svg>
                        <span><?= e(trans('home.agents_mode_factory')) ?></span>
                    </button>
                    <button type="button" class="mode-btn" id="mode-network-btn" data-globe-mode="network" role="tab" aria-selected="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 0 0 18M12 3a14 14 0 0 1 0 18"/></svg>
                        <span><?= e(trans('home.agents_mode_network')) ?></span>
                    </button>
                </div>
                <span class="agents-map-count">
                    <span aria-hidden="true"></span>
                    <?= e(trans('home.agents_network_label')) ?>
                </span>
            </div>
        </header>

        <div class="agents-map-layout agents-globe-layout">
            <script type="application/json" data-globe-network><?= $globeJson ?></script>
            <div class="agents-map-visual"
                 id="agents-world-map"
                 data-agents-map
                 data-map-reset-label="<?= e(trans('home.agents_map_reset')) ?>"
                 data-map-loading="<?= e(trans('home.agents_map_loading')) ?>"
                 data-map-error="<?= e(trans('home.agents_map_error')) ?>"
                 data-map-factory-latitude="<?= e((string) $factoryCoordinates['latitude']) ?>"
                 data-map-factory-longitude="<?= e((string) $factoryCoordinates['longitude']) ?>"
                 data-map-factory-label="<?= e(trans('home.agents_factory')) ?>"
                 <?= $hasFactoryHub ? 'data-map-factory-country="turkey"' : '' ?>
                 data-map-hubs="<?= e(implode(',', array_keys($hubKeys))) ?>"
                 data-map-routes="<?= e(json_encode($routesConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                 aria-label="<?= e(trans('home.agents_map_desc')) ?>">
                <div class="globe-viewport" id="globe-viewport">
                    <canvas id="globe-canvas" aria-label="<?= e(trans('home.agents_map_title')) ?>"></canvas>
                    <div id="globe-labels" aria-label="<?= e(trans('home.agents_map_title')) ?>"></div>
                </div>
                <?php if (!$hasFactoryHub): ?>
                    <span class="agents-map-location-data"
                          hidden
                          data-map-factory
                          data-latitude="<?= e((string) $factoryCoordinates['latitude']) ?>"
                          data-longitude="<?= e((string) $factoryCoordinates['longitude']) ?>"
                          data-label="<?= e(trans('home.agents_factory_map_label')) ?>"></span>
                <?php endif; ?>
                <div class="left-controls">
                    <button type="button" class="glass-ctrl-single" id="btn-center-factory" title="<?= e(trans('home.agents_center_factory')) ?>" aria-label="<?= e(trans('home.agents_center_factory')) ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/></svg>
                    </button>
                    <div class="glass-ctrl-zoom">
                        <button type="button" id="globe-zoom-in" title="<?= e(trans('home.agents_zoom_in')) ?>" aria-label="<?= e(trans('home.agents_zoom_in')) ?>">+</button>
                        <button type="button" id="globe-zoom-out" title="<?= e(trans('home.agents_zoom_out')) ?>" aria-label="<?= e(trans('home.agents_zoom_out')) ?>">&minus;</button>
                    </div>
                    <button type="button" class="glass-ctrl-single" id="globe-reset" title="<?= e(trans('home.agents_map_reset')) ?>" aria-label="<?= e(trans('home.agents_map_reset')) ?>">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/></svg>
                    </button>
                </div>
                <p class="agents-map-status" data-map-status role="status" hidden></p>
            </div>

            <aside class="agents-map-details" aria-label="<?= e(trans('home.agents_details_label')) ?>" aria-live="polite">
                <div class="agents-map-details-top">
                    <span class="agents-map-details-index"><?= e(trans('home.agents_details_eyebrow')) ?></span>
                    <span class="agents-map-details-signal" aria-hidden="true"><i></i><i></i><i></i></span>
                </div>

                <div class="agents-map-details-body">
                <?php foreach ($agentPoints as $key => $agent):
                    $pinType = (string) ($agent['type'] ?? 'agent');
                    $isHub = isset($hubKeys[$key]);
                    $isFactoryHub = $hasFactoryHub && $key === 'turkey';
                    $countryName = $getCountryName($key, $agent);
                    $name = trim((string) ($agent['name'] ?? ''));
                    if ($name === '') {
                        $name = $pinType === 'delivered'
                            ? ($agent['project'] ?? trans('home.agents_delivered_default'))
                            : trans('home.agents_name_default');
                    }
                    $city = trim((string) ($agent['city'] ?? ''));
                    $address = trim((string) ($agent['address'] ?? ''));
                    $phone = trim((string) ($agent['phone'] ?? ''));
                    $email = trim((string) ($agent['email'] ?? ''));
                    $coverage = trim((string) ($agent['coverage'] ?? ''));
                    $contactPerson = trim((string) ($agent['contact_person'] ?? ''));
                    $description = trim((string) ($agent['description'] ?? ''));
                    $project = trim((string) ($agent['project'] ?? ''));
                    $hasContactDetails = $contactPerson !== '' || $phone !== '' || $email !== '';
                    /* Two locations are not dealerships: the factory country and the
                       European coordination hub. Their cards say so. */
                    if ($pinType === 'delivered') {
                        $role = trans('home.agents_role_delivered');
                    } elseif ($isHub) {
                        $role = trans('home.agents_role_hub');
                    } elseif ($isFactoryHub) {
                        $role = trans('home.agents_role_factory');
                    } else {
                        $role = trans('home.agents_role');
                    }
                    /* A market with no named agent on file still needs somewhere to
                       write: the export office is LUFLY's own address, so nothing is
                       borrowed from another country and no panel is left empty. */
                    $needsExportOffice = $phone === '' && $email === '';
                ?>
                    <div class="agents-map-card<?= $isFactoryHub ? ' agents-map-card--factory' : '' ?>"
                         id="agent-card-<?= e($key) ?>"
                         data-agent-card="<?= e($key) ?>"
                         data-card-type="<?= e($pinType) ?>"
                         <?= $key === $firstAgent ? '' : 'hidden' ?>>
                        <div class="agents-map-card-identity">
                            <div class="agents-map-card-identity-copy">
                                <span class="agents-map-card-country"><img class="agents-map-card-flag" src="<?= e($flagUrlByKey[$key] ?? '') ?>" alt="" width="20" height="15" aria-hidden="true"><?= e($countryName) ?></span>
                                <h3><?= e($name) ?></h3>
                                <p class="agents-map-card-role"><?= e($role) ?></p>
                            </div>
                            <?php if ($isFactoryHub): ?>
                                <div class="agents-map-card-photo">
                                    <img src="<?= e(asset('frontend/vendor/earth/lufly-factory.jpg')) ?>" alt="LUFLY Factory headquarters" width="180" height="130" loading="lazy">
                                </div>
                            <?php else: ?>
                                <div class="agents-map-card-country-mark" aria-hidden="true"><img src="<?= e($flagUrlByKey[$key] ?? '') ?>" alt="" width="40" height="30"></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($description !== ''): ?>
                            <p class="agents-map-card-description"><?= e($description) ?></p>
                        <?php elseif (!$hasContactDetails && $pinType === 'agent'): ?>
                            <p class="agents-map-card-description"><?= e(trans('home.agents_info_placeholder')) ?></p>
                        <?php endif; ?>
                        <ul class="agents-map-contact">
                            <?php if ($project !== ''): ?>
                                <li class="agents-map-contact-project"><span><?= e(trans('home.agents_project_label')) ?></span><?= e($project) ?></li>
                            <?php endif; ?>
                            <?php if ($city !== ''): ?>
                                <li class="agents-map-contact-city"><span><?= e(trans('home.agents_city_label')) ?></span><?= e($city) ?></li>
                            <?php endif; ?>
                            <?php if ($address !== ''): ?>
                                <li class="agents-map-contact-address"><span><?= e(trans('home.agents_address_label')) ?></span><?= e($address) ?></li>
                            <?php endif; ?>
                            <?php if ($coverage !== ''): ?>
                                <li class="agents-map-contact-coverage"><span><?= e(trans('home.agents_coverage_label')) ?></span><?= e($coverage) ?></li>
                            <?php endif; ?>
                            <?php if ($contactPerson !== ''): ?>
                                <li class="agents-map-contact-person"><span><?= e(trans('home.agents_contact_person_label')) ?></span><?= e($contactPerson) ?></li>
                            <?php endif; ?>
                            <?php if ($phone !== ''): ?>
                                <li class="agents-map-contact-phone"><span><?= e(trans('home.agents_phone_label')) ?></span><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $phone) ?? '') ?>"><?= e($phone) ?></a></li>
                            <?php endif; ?>
                            <?php if ($email !== ''): ?>
                                <li class="agents-map-contact-email"><span><?= e(trans('home.agents_email_label')) ?></span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                            <?php endif; ?>
                        </ul>
                        <?php if ($needsExportOffice): ?>
                            <div class="agents-map-card-fallback">
                                <span><?= e(trans('home.agents_export_office_label')) ?></span>
                                <?php $exportPhone = (string) config('planner.handoff.phone', '+90 850 3040 817'); ?>
                                <?php $exportEmail = (string) config('planner.handoff.email', 'info@lufly.tr'); ?>
                                <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $exportPhone) ?? '') ?>"><?= e($exportPhone) ?></a>
                                <a href="mailto:<?= e($exportEmail) ?>"><?= e($exportEmail) ?></a>
                            </div>
                        <?php endif; ?>
                        <button type="button" class="agents-map-card-cta" data-agent-details-open>
                            <span class="agents-map-card-cta-label">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/></svg>
                                <?= e(trans($isFactoryHub ? 'home.agents_cta_factory' : 'home.agents_cta_partner')) ?>
                            </span>
                            <span class="agents-map-card-cta-arrow" aria-hidden="true">→</span>
                        </button>
                    </div>
                <?php endforeach; ?>
                </div>

                <div class="agents-map-details-foot">
                    <span aria-hidden="true"></span>
                    <?= e(trans('home.agents_details_hint')) ?>
                </div>
            </aside>
        </div>

        <dialog class="agents-map-details-dialog" data-agent-details-dialog aria-label="<?= e(trans('home.agents_details_label')) ?>">
            <button type="button" class="agents-map-details-dialog-close" data-agent-details-close aria-label="<?= e(trans('common.close')) ?>">×</button>
            <div data-agent-details-dialog-content></div>
        </dialog>

        <details class="agents-globe-directory">
            <summary><?= e(trans('home.agents_directory_label')) ?></summary>
            <div class="agents-globe-directory-list">
                <?php foreach ($agentPoints as $key => $agent):
                    $countryName = $getCountryName($key, $agent);
                    $mapLabel = $getMapLabel($key, $agent);
                    $pinType = (string) ($agent['type'] ?? 'agent');
                    $isHub = isset($hubKeys[$key]);
                    /* Only the country that hosts the factory carries the factory
                       coordinates for the fallback marker; every other hub keeps its
                       own pin on its own coordinates. */
                    $isFactoryHub = $hasFactoryHub && $key === 'turkey';
                ?>
                    <button class="agents-map-location-data<?= $isHub ? ' is-hub' : '' ?>"
                            type="button"
                            data-agent-pin="<?= e($key) ?>"
                            data-pin-type="<?= e($pinType) ?>"
                            <?= $isFactoryHub ? 'data-map-factory ' : '' ?>data-latitude="<?= e((string) $getCoordinate($agent, 'latitude', 0)) ?>"
                            data-longitude="<?= e((string) $getCoordinate($agent, 'longitude', 0)) ?>"
                            data-label="<?= e($mapLabel) ?>"
                            aria-controls="agent-card-<?= e($key) ?>"
                            aria-pressed="<?= $key === $firstAgent ? 'true' : 'false' ?>"
                            aria-label="<?= e(trans('home.agents_pin_label', ['country' => $countryName])) ?>">
                        <?= e($mapLabel) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </details>

        <div class="agents-map-legend" aria-label="<?= e(trans('home.agents_legend_label')) ?>">
            <span class="legend-item"><i class="legend-swatch legend-swatch--factory" aria-hidden="true"></i><?= e(trans('home.agents_factory')) ?></span>
            <span class="legend-item"><i class="legend-swatch legend-swatch--europe-hub" aria-hidden="true"></i><?= e(trans('home.agents_europe_hub')) ?></span>
            <span class="legend-item"><i class="legend-swatch legend-swatch--dealer" aria-hidden="true"></i><?= e(trans('home.agents_role')) ?></span>
            <span class="legend-item"><i class="legend-swatch legend-swatch--priority" aria-hidden="true"></i><?= e(trans('home.agents_priority_markets')) ?></span>
            <span class="legend-item"><i class="legend-swatch legend-swatch--route" aria-hidden="true"></i><?= e(trans('home.agents_routes')) ?></span>
            <span class="agents-map-legend-note"><?= e(trans('home.agents_legend_note')) ?></span>
        </div>
    </div>
</section>
<?php endif; ?>
