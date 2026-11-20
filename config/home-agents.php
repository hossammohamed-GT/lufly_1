<?php

declare(strict_types=1);

/**
 * LUFLY Authorized Dealer Network — one entry per country on the world map.
 *
 * Each entry carries ONLY that country's own representative data. A marker
 * opens exactly the card built from its own entry, so no country can inherit
 * another country's contact details.
 *
 * Fields
 *   country          ISO-ish key used by resources/lang/*\/home.php for the
 *                    translated country name and map label
 *   latitude/longitude
 *   name             company / representative name shown as the card title
 *                    (empty => the translated default title is used)
 *   city, address    optional office details
 *   coverage         optional coverage wording
 *   contact_person   the named local agent
 *   phone, email
 *   description      optional sentence under the title
 *   hub              true for a coordination hub drawn as the gold circle
 *                    (matched to the factory marker). Never a dealer pin.
 *   routes_origin    true when the directional route layer starts here
 */
return [
    'factory' => [
        'country' => 'turkey',
        'latitude' => 37.0662,
        'longitude' => 37.3833,
    ],

    'agents' => [
        /* ---------------------------------------------------------------
         * Türkiye — the country the factory sits in. Local agent: Fatma.
         * ------------------------------------------------------------- */
        'turkey' => [
            'country' => 'turkey',
            'latitude' => 37.0662,
            'longitude' => 37.3833,
            'name' => 'LUFLY Factory',
            'label_trans' => 'home.agents_factory', // map label stays "LUFLY Factory · Türkiye"
            'city' => 'Gaziantep',
            'phone' => '+90 850 3040 817',
            'email' => 'info@lufly.tr',
            'contact_person' => 'Fatma',
            'description' => '',
        ],

        'uae' => [
            'country' => 'uae',
            'latitude' => 25.2048,
            'longitude' => 55.2708,
            'name' => 'Lufly',
            'phone' => '+971502112139',
            'email' => 'Info@Lufly.tr',
            'contact_person' => 'Abdullah yasser',
            'description' => '',
        ],

        'saudi_arabia' => [
            'country' => 'saudi_arabia',
            'latitude' => 24.7136,
            'longitude' => 46.6753,
            'name' => 'Lufly',
            'phone' => '+971502112139',
            'email' => 'Info@Lufly.tr',
            'contact_person' => 'Abdullah yasser',
            'description' => '',
        ],

        'oman' => [
            'country' => 'oman',
            'latitude' => 23.588,
            'longitude' => 58.3829,
            'name' => 'Lufly',
            'phone' => '+971502112139',
            'email' => 'Info@Lufly.tr',
            'contact_person' => 'Abdullah yasser',
            'description' => '',
        ],

        'qatar' => [
            'country' => 'qatar',
            'latitude' => 25.2854,
            'longitude' => 51.531,
            'name' => 'Lufly',
            'phone' => '+971502112139',
            'email' => 'Info@Lufly.tr',
            'contact_person' => 'Abdullah yasser',
            'description' => '',
        ],

        'bahrain' => [
            'country' => 'bahrain',
            'latitude' => 26.2285,
            'longitude' => 50.586,
            'name' => 'Lufly',
            'phone' => '+971502112139',
            'email' => 'Info@Lufly.tr',
            'contact_person' => 'Abdullah yasser',
            'description' => '',
        ],

        'egypt' => [
            'country' => 'egypt',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
            'name' => 'Global Trading',
            'city' => '',
            'address' => '',
            'phone' => '+971 58 993 0000',
            'email' => 'info@globaltradinguae.com',
            'coverage' => '',
            'contact_person' => 'Yasser',
            'description' => '',
        ],

        /* ---------------------------------------------------------------
         * Libya — its own representative. Previously this marker had no
         * entry of its own, so it fell back to another country's card.
         * ------------------------------------------------------------- */
        'libya' => [
            'country' => 'libya',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'name' => 'LUFLY Libya',
            'city' => 'Tripoli',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        'jordan' => [
            'country' => 'jordan',
            'latitude' => 31.9539,
            'longitude' => 35.9106,
            'name' => 'Al Maeen engineering',
            'city' => '',
            'address' => '',
            'phone' => '+962 7 9911 1114',
            'email' => '',
            'coverage' => '',
            'contact_person' => '',
            'description' => '',
        ],

        /* ---------------------------------------------------------------
         * Czechia — the European coordination hub, drawn as the gold circle
         * (identical to the Türkiye factory circle). It opens its own card
         * and is the origin of the three European routes.
         * ------------------------------------------------------------- */
        'czechia' => [
            'country' => 'czechia',
            'latitude' => 50.0755,
            'longitude' => 14.4378,
            'name' => 'LUFLY Europe',
            'city' => 'Prague',
            'address' => '',
            'phone' => '',
            'email' => '',
            'coverage' => '',
            'contact_person' => '',
            'description' => '',
            'hub' => true,
            'routes_origin' => true,
        ],

        /* ---------------------------------------------------------------
         * European markets reached from the Czechia hub. They used to exist
         * only as decorative route pins with no card at all; now each one
         * opens its own details panel like every other location.
         * ------------------------------------------------------------- */
        'poland' => [
            'country' => 'poland',
            'latitude' => 52.2297,
            'longitude' => 21.0122,
            'name' => 'LUFLY Poland',
            'city' => 'Warsaw',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        'italy' => [
            'country' => 'italy',
            'latitude' => 41.9028,
            'longitude' => 12.4964,
            'name' => 'LUFLY Italy',
            'city' => 'Rome',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        'spain' => [
            'country' => 'spain',
            'latitude' => 40.4168,
            'longitude' => -3.7038,
            'name' => 'LUFLY Spain',
            'city' => 'Madrid',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        /* ---------------------------------------------------------------
         * North African markets reached from the Türkiye factory. Also
         * route-only pins before; now they carry their own panel.
         * ------------------------------------------------------------- */
        'morocco' => [
            'country' => 'morocco',
            'latitude' => 33.5731,
            'longitude' => -7.5898,
            'name' => 'LUFLY Morocco',
            'city' => 'Casablanca',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        'algeria' => [
            'country' => 'algeria',
            'latitude' => 36.7538,
            'longitude' => 3.0588,
            'name' => 'LUFLY Algeria',
            'city' => 'Algiers',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],

        'kuwait' => [
            'country' => 'kuwait',
            'latitude' => 29.3759,
            'longitude' => 47.9774,
            'name' => 'LUFLY Kuwait',
            'city' => '',
            'phone' => '',
            'email' => '',
            'contact_person' => '',
            'description' => '',
        ],
    ],

    /*
     * Delivered Markets & Project Destinations (مناطق المبيعات والتصدير والمشاريع المنفذة)
     * Add any countries or project locations where LUFLY products were shipped/installed.
     * Example:
     * 'germany' => [
     *     'country' => 'germany',
     *     'country_name' => 'Germany', // Optional custom display name
     *     'label' => 'Berlin Project', // Optional map label
     *     'latitude' => 52.5200,
     *     'longitude' => 13.4050,
     *     'name' => 'Luxury Hotel Project',
     *     'project' => 'Grand Hyatt Sanitary Suite',
     *     'city' => 'Berlin',
     *     'description' => 'Supplied 120 custom architectural mixers and concealed systems.',
     * ],
     */
    'delivered_markets' => [
        // Add your delivered destinations here when ready
    ],
];
