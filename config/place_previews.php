<?php

// Public link previews, keyed by OSM feature rather than a local database ID.
// Use the publisher's share thumbnail only. Never import these as owner uploads.
return [
    'way/477315497' => [ // Davao Hub Dormitel, General Luna Street
        [
            'source' => 'https://davaohubbnb.com/',
            'credit' => 'Davao Hub Bed & Breakfast',
            'alt' => 'Guest room with three beds and a mirror at Davao Hub',
            'url' => 'https://davaohubbnb.com/images/uploads/538/3478_757davao_hub__75_.webp',
        ],
    ],
    'node/6551975685' => [ // Housemates Dormitel, Mamay Road
        [
            'source' => 'https://www.trip.com/hotels/davao-hotel-detail-2900437/housemates-dormitel/',
            'alt' => 'Interior with a luggage bench at Housemates Dormitel',
            'credit' => 'Trip.com',
            'url' => 'https://ak-d.tripcdn.com/images/220411000000r0nm27B2C_R_960_660_R5_D.jpg',
        ],
    ],
    'node/3339875262' => [ // Green Windows Dorm & Hotel, FTC Tower, Mount Apo Street
        [
            'source' => 'https://www.trip.com/hotels/davao-hotel-detail-92382139/green-windows-dormitel/',
            'alt' => 'Guest room with two beds at Green Windows',
            'credit' => 'Trip.com',
            'url' => 'https://ak-d.tripcdn.com/images/0586c12000srmbqupB4B0_R_960_660_R5_D.jpg',
        ],
        [
            'source' => 'https://www.trip.com/hotels/davao-hotel-detail-57641450/green-windows-dormitel-188/',
            'alt' => 'Seating area at Green Windows',
            'credit' => 'Trip.com',
            'url' => 'https://ak-d.tripcdn.com/images/0581212000ubhu9zfC31D_R_960_660_R5_D.jpg',
        ],
        [
            'source' => 'https://www.pinasmuna.com/2012/06/davao-city-green-windows-dormitel.html',
            'credit' => 'Pinas Muna, 2012',
            'alt' => 'Ground floor lobby of Green Windows in 2012',
            'url' => 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjTBrhkmF_ItwSPY4NFLGiAJFHBEY882oMpoXTxgebE3vi9o6XNFfXKMmcaHjHVyWLxySFUqLKApBlsXb1uo0peyZ_ZqaWtbvqXtNS1IhJIMAjGoHLljQhrpPO25FSRlqWKZbBPwDwe-cpd/w1200-h630-p-k-no-nu/Ground+Floor+Lobby+of+Green+Windows+Dormitel+Davao+City.jpg',
        ],
    ],
];
