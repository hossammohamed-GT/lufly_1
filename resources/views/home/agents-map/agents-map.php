<?php

declare(strict_types=1);

/** @var Core\View\View $view */
$view->pushStyle('frontend/vendor/leaflet/leaflet.css');
$view->pushScript('frontend/vendor/leaflet/leaflet.js');
$view->pushDeferredStyle('frontend/home/agents-map/agents-map.css');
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

/* The country that hosts the factory. It is a normal location with its own
   card (local agent, Turkish line), but it is drawn as the factory circle and
   starts the Middle-East route fan. It replaced the old decorative factory
   span, which had no card of its own and therefore kept showing another
   country's details when clicked. */
$hasFactoryHub = isset($agentPoints['turkey']);
$factoryCountryName = trans('home.agents_country_turkey');

/* Open the map on the factory's own country instead of whichever entry
   happens to come first in the config. */
$firstAgent = $hasFactoryHub
    ? 'turkey'
    : (string) array_key_first($agentPoints);

$hubKeys = [];
foreach ($agentPoints as $key => $point) {
    if (!empty($point['hub']) || !empty($point['routes_origin'])) {
        $hubKeys[$key] = true;
    }
}
?>
<?php if ($agentPoints !== []): ?>
<section class="agents-map-section scroll-section" id="global-agents" aria-labelledby="agents-map-title">
    <div class="container">
        <header class="agents-map-heading scroll-reveal">
            <div>
                <span class="section-tag"><?= e(trans('home.agents_tag')) ?></span>
                <h2 class="section-title" id="agents-map-title"><?= e(trans('home.agents_title')) ?></h2>
                <p class="agents-map-intro"><?= e(trans('home.agents_desc')) ?></p>
            </div>
            <span class="agents-map-count">
                <span aria-hidden="true"></span>
                <?= e(trans('home.agents_network_label')) ?>
            </span>
        </header>

        <div class="agents-map-layout">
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
                            tabindex="-1"
                            aria-hidden="true"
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
                <?php if (!$hasFactoryHub): ?>
                    <span class="agents-map-location-data"
                          hidden
                          data-map-factory
                          data-latitude="<?= e((string) $factoryCoordinates['latitude']) ?>"
                          data-longitude="<?= e((string) $factoryCoordinates['longitude']) ?>"
                          data-label="<?= e(trans('home.agents_factory_map_label')) ?>"></span>
                <?php endif; ?>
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
                    <div class="agents-map-card"
                         id="agent-card-<?= e($key) ?>"
                         data-agent-card="<?= e($key) ?>"
                         data-card-type="<?= e($pinType) ?>"
                         <?= $key === $firstAgent ? '' : 'hidden' ?>>
                        <span class="agents-map-card-country"><?= e($countryName) ?></span>
                        <h3><?= e($name) ?></h3>
                        <p class="agents-map-card-role"><?= e($role) ?></p>
                        <?php if ($description !== ''): ?>
                            <p class="agents-map-card-description"><?= e($description) ?></p>
                        <?php elseif (!$hasContactDetails && $pinType === 'agent'): ?>
                            <p class="agents-map-card-description"><?= e(trans('home.agents_info_placeholder')) ?></p>
                        <?php endif; ?>
                        <ul class="agents-map-contact">
                            <?php if ($project !== ''): ?>
                                <li><span><?= e(trans('home.agents_project_label')) ?></span><?= e($project) ?></li>
                            <?php endif; ?>
                            <?php if ($city !== ''): ?>
                                <li><span><?= e(trans('home.agents_city_label')) ?></span><?= e($city) ?></li>
                            <?php endif; ?>
                            <?php if ($address !== ''): ?>
                                <li><span><?= e(trans('home.agents_address_label')) ?></span><?= e($address) ?></li>
                            <?php endif; ?>
                            <?php if ($coverage !== ''): ?>
                                <li><span><?= e(trans('home.agents_coverage_label')) ?></span><?= e($coverage) ?></li>
                            <?php endif; ?>
                            <?php if ($contactPerson !== ''): ?>
                                <li><span><?= e(trans('home.agents_contact_person_label')) ?></span><?= e($contactPerson) ?></li>
                            <?php endif; ?>
                            <?php if ($phone !== ''): ?>
                                <li><span><?= e(trans('home.agents_phone_label')) ?></span><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $phone) ?? '') ?>"><?= e($phone) ?></a></li>
                            <?php endif; ?>
                            <?php if ($email !== ''): ?>
                                <li><span><?= e(trans('home.agents_email_label')) ?></span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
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
                    </div>
                <?php endforeach; ?>
                </div>

                <div class="agents-map-details-foot">
                    <span aria-hidden="true"></span>
                    <?= e(trans('home.agents_details_hint')) ?>
                </div>
            </aside>
        </div>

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
