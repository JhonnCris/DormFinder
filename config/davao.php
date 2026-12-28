<?php

return [
    // Google Maps marked these locations permanently closed. Match the OSM record, never the name alone.
    'closed_osm_ids' => [
        'way/1171456610',   // Big Ben Suites, Doña Vicenta
        'node/5128202823',  // Crystal Dove Dormitel, Mamay Road
        'way/406207667',    // Divine Savior Dormitory, 102 Juan Luna Street
        'node/1274038931',  // Piazza Luna Dormitel, 70-A Juan Luna Street
    ],

    // A price not confirmed by the owner for longer than this is flagged as possibly outdated.
    'price_stale_days' => 60,

    // This many different people flagging a place as a scam sends it back to the review queue.
    'scam_auto_hide' => 3,

    'center' => ['lat' => 7.0650, 'lng' => 125.6080],
    'zoom'   => 12,

    // Listings must be pinned inside this box (roughly the Davao Region).
    'bounds' => ['south' => 6.55, 'north' => 7.95, 'west' => 124.95, 'east' => 126.35],

    // Quick-pick campuses for "near my school". Coordinates are from OpenStreetMap.
    'schools' => [
        ['name' => 'Ateneo de Davao University',                 'lat' => 7.0720, 'lng' => 125.6133],
        ['name' => 'University of Mindanao (Matina)',            'lat' => 7.0672, 'lng' => 125.5951],
        ['name' => 'University of Mindanao (Bolton, Main)',      'lat' => 7.0672, 'lng' => 125.6096],
        ['name' => 'USeP (Obrero)',                              'lat' => 7.0857, 'lng' => 125.6162],
        ['name' => 'USeP (Mintal)',                              'lat' => 7.0958, 'lng' => 125.4980],
        ['name' => 'UP Mindanao (Mintal)',                       'lat' => 7.0850, 'lng' => 125.4790],
        ['name' => 'Holy Cross of Davao College',                'lat' => 7.0775, 'lng' => 125.6164],
        ['name' => 'San Pedro College',                          'lat' => 7.0780, 'lng' => 125.6156],
        ['name' => 'University of the Immaculate Conception',    'lat' => 7.0699, 'lng' => 125.6001],
        ['name' => 'Mapúa Malayan Colleges Mindanao',            'lat' => 7.0640, 'lng' => 125.5957],
        ['name' => 'Brokenshire College',                        'lat' => 7.0750, 'lng' => 125.5962],
        ['name' => 'Davao Doctors College',                      'lat' => 7.0719, 'lng' => 125.6037],
        ['name' => 'Assumption College of Davao',                'lat' => 7.0882, 'lng' => 125.6242],
        ['name' => 'Lyceum of the Philippines University',       'lat' => 7.1409, 'lng' => 125.6463],
    ],
];
