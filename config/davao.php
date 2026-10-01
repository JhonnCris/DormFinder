<?php

return [
    // A price not confirmed by the owner for longer than this is flagged as possibly outdated.
    'price_stale_days' => 60,

    'center' => ['lat' => 7.0650, 'lng' => 125.6080],
    'zoom'   => 12,

    // Listings must be pinned inside this box (roughly the Davao Region).
    'bounds' => ['south' => 6.55, 'north' => 7.95, 'west' => 124.95, 'east' => 126.35],

    // Quick-pick campuses for "near my school". Coordinates are APPROXIMATE - verify before launch.
    'schools' => [
        ['name' => 'Ateneo de Davao University',          'lat' => 7.0722, 'lng' => 125.6120],
        ['name' => 'University of Mindanao (Matina)',     'lat' => 7.0590, 'lng' => 125.5962],
        ['name' => 'USeP (Obrero)',                       'lat' => 7.0870, 'lng' => 125.6170],
        ['name' => 'UP Mindanao (Mintal)',                'lat' => 7.0845, 'lng' => 125.4945],
        ['name' => 'Holy Cross of Davao College',         'lat' => 7.0745, 'lng' => 125.6285],
        ['name' => 'San Pedro College',                   'lat' => 7.0655, 'lng' => 125.6095],
        ['name' => 'University of the Immaculate Conception', 'lat' => 7.0640, 'lng' => 125.6110],
    ],
];
