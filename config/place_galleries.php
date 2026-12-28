<?php

// The building and the business node share the same signed entrance on C. M. Recto.
$vhila = [
    'street_view' => 'https://www.google.com/maps/embed?pb=!4v1798417107813!6m8!1m7!1s4RQrnILt5SZSRSHqMBsowg!2m2!1d7.0686335!2d125.6111103!3f154.82!4f0!5f0.7820865974627469',
    'url' => 'https://www.google.com/maps/@?api=1&map_action=pano&pano=4RQrnILt5SZSRSHqMBsowg&heading=154.82',
    'label' => 'Open Street View in Google Maps',
];

// Keep publisher links as fallbacks. Heights are for public Facebook posts at 350px wide.
return [
    'node/2344261028' => [ // Nikkie's Dormitory, Aurora Quezon Street
        'street_view' => 'https://www.google.com/maps/embed?pb=!4v1798417355947!6m8!1m7!1swTsvQA5BbFWBw54oLoYkUA!2m2!1d7.0660384!2d125.6143859!3f292.24!4f0!5f0.7820865974627469',
        'place_id' => 'ChIJqQXjboNt-TIRsZkvFP52-D4',
        'url' => 'https://www.google.com/maps/@7.0674946,125.6161115,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICkvZ_Tag!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wgh_ZQzxqPoEI0bGlXD7kA5Fmo2UegNVVsnmWjYneSg6pbyboI1V4RBSXI5Ck3RZZV4_-vjlw4Ja32uNCjvyStME_-sd7u02xjXCuH0z_42927UMDntXeLVh0w5rkVilZAITpGu%3Dw86-h152-k-no!7i2322!8i4128',
        'label' => 'View photo on Google Maps (May 2019)',
    ],
    'node/1240465366' => [ // Clyde's Dormitory
        'street_view' => 'https://www.google.com/maps/embed?pb=!4v1798417363143!6m8!1m7!1sbbgjU4yNmpnREaz-oGHrlw!2m2!1d7.0769108!2d125.6191429!3f348.42!4f-3.3100000000000023!5f0.7820865974627469',
        'url' => 'https://www.google.com/maps/@?api=1&map_action=pano&pano=bbgjU4yNmpnREaz-oGHrlw&heading=348.42',
        'label' => 'Open Street View in Google Maps',
    ],
    'way/274892206' => $vhila,
    'node/1343137882' => $vhila,
    'node/1274044089' => [ // St. Therese of Lisieux Residence Hall, C. M. Recto Avenue
        'place_id' => 'ChIJN-f9lp1t-TIRCaH4zR-jxhs',
        'url' => 'https://www.google.com/maps/@7.0705679,125.611539,3a,75y,90t/data=!3m8!1e2!3m6!1s7XrZWTKxpO_8P6crPojVbZsnhy0blceX_QiyyGnle2rvNRAt6PJVYYX8ePCiCNOcwA!2e9!3e27!6s%2F%2Flh3.googleusercontent.com%2F7XrZWTKxpO_8P6crPojVbZsnhy0blceX_QiyyGnle2rvNRAt6PJVYYX8ePCiCNOcwA%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'way/711231993' => [ // Indian Dormitory Tower
        'place_id' => 'ChIJSWpZEABt-TIRba_QIA97_Fc',
        'url' => 'https://www.google.com/maps/@7.0898856,125.6078913,3a,75y,90t/data=!3m8!1e2!3m6!1sCIABIhBzNV-9KU-oq8nxZjIfFrhu!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WjNnOYLczCtfe1nrGRPtV7OEcX2RpmhJW_VKhDYhpBAlAOqL8jmj6N1SbMXZUWhqqM8m7dwvS78GwyFpgmxPVlk7qYt-pChwExjJmHtNMg2gR0H_zcEuE6Lvb-PmF5WXWs4omkvGQyeg8k4%3Dw145-h86-k-no!7i2560!8i1517',
        'label' => 'See Zenith Tower (DMEMS) on Google Maps (Jun 2026)',
    ],
    'way/406212556' => [ // Hotel Efemela, Vinzon Street
        'facebook_photo' => '269819551816875',
        'height' => 545,
        'url' => 'https://www.facebook.com/hotelefemela/photos',
        'label' => 'See photos on Facebook',
    ],
    'node/1252307826' => [ // TCC Condo-Hostel, Toril
        'facebook_photo' => '848679566961479',
        'height' => 306,
        'url' => 'https://www.facebook.com/oyo192tcccondohostel/photos',
        'label' => 'See photos on Facebook',
        'notice' => 'The map pins for TCC differ by about 790 m. Confirm the entrance on Bayanihan Street with the property before visiting.',
    ],
    'way/503895336' => [ // MyPlace Dormitel, Veloso Street
        'facebook_photo' => '234202830461874',
        'height' => 388,
        'url' => 'https://www.facebook.com/MyPlaceDormitel/photos',
        'label' => 'See photos on Facebook',
    ],
    'node/12880916443' => [ // 100 Roxas Avenue
        'facebook_photo' => '1596573757343896',
        'height' => 590,
        'url' => 'https://www.facebook.com/100RoxasAvenue/photos',
        'label' => 'See photos on Facebook',
    ],
    'way/1099472752' => [ // Peniel Dormitory
        'url' => 'https://www.google.com/maps/@7.0878857,125.4951347,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDBsrWuUA!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wjfr1kG6dnBu2GMN0Ind50fo64XJ23LpJ10JnxxHw13U1GAYSr6tMnjR3nCzfNxkOnkCTA-uI6cxpkdobN24GsMg-uKRsytRiRzNCW1O5_24f5jYiV1XDYIGCam13grbKUuVpU%3Dw114-h86-k-no!7i4640!8i3472',
        'label' => 'View photo on Google Maps (Jan 2023)',
    ],
    'way/586833640' => [ // Elias B. Lopez Dormitory Hall
        'url' => 'https://www.google.com/maps/@7.0840043,125.4852009,3a,75y,90t/data=!3m8!1e2!3m6!1slGZIDBtcRbyO66W1FD_WdQ_GZSDcXubvhFlXG34SthTn34DHoTGUfHr2UY7C1_Q!2e9!3e27!6s%2F%2Flh5.googleusercontent.com%2FlGZIDBtcRbyO66W1FD_WdQ_GZSDcXubvhFlXG34SthTn34DHoTGUfHr2UY7C1_Q%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Oct 2016)',
    ],
    'way/543520041' => [ // Arkiville Boarding House
        'place_id' => 'ChIJtWO2PxgS-TIR7WS_ZTJbGvI',
        'url' => 'https://www.google.com/maps/@7.086145,125.4882568,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICMvKDXwQE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wgmvq3MNV1gRlteMr6IJaQWGqcbzOTmi0yNQycr4d5CM2m0JGA9asWAio5LQ6u4jztnDK2Nu2cdMy1S8vK39NOjyhg3jmgZLso217k3LIlFCQWQUEcf4ZjYjyOaeJIUWD2nFSh6Rg%3Dw152-h86-k-no!7i1920!8i1080',
        'label' => 'View photo on Google Maps (Nov 2019)',
    ],
    'way/542684333' => [ // Eleanor's Boarding House
        'url' => 'https://www.google.com/maps/@7.088007,125.49231,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICJ9dmEyQE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wied4xJc8ryUv8aJ9R7_3V1N8vfC9I9SFfYFtP9XWBO89DqPxJdneKtmXXOHczDDPuxh6q8mMjfViyEQrycR4NCQuv4kjUSk35KzZ_tKhdwoRpEAeNS9MrQA3LoGfTh2tiXLkaVFg%3Dw86-h114-k-no!7i1080!8i1440',
        'label' => 'View photo on Google Maps (Jul 2023)',
    ],
    'way/503895337' => [ // Aldor Dormitel
        'url' => 'https://www.google.com/maps/@7.0871538,125.6134365,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDE5YjC8gE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhgrS5Hy85j0CSciVWrqV-UOv3AEhf8UvXHknytBTuxY42nkU4-yOUAnz8Cu1GA2HCIskJW2sTeTWtXvbtxTTn161IPHXZQSzi_gWIQusla0QKy79Jhow_6TiVHbf_JlJnDVJ1iTA%3Dw86-h152-k-no!7i1080!8i1920',
        'label' => 'View photo on Google Maps (Nov 2017)',
    ],
    'way/466560026' => [ // Charlotte Dormitel
        'place_id' => 'ChIJPdpdYptt-TIRYlmz1h6_Vv8',
        'url' => 'https://www.google.com/maps/@7.0688105,125.6151272,3a,75y,90t/data=!3m8!1e2!3m6!1st2a8xCMfOrjz5LTCHnUlfmI7iBM7VHc8Fyzn7b3RKZSj4j5NMlsOGOIXWI8IoYlJ7w!2e9!3e27!6s%2F%2Flh3.googleusercontent.com%2Ft2a8xCMfOrjz5LTCHnUlfmI7iBM7VHc8Fyzn7b3RKZSj4j5NMlsOGOIXWI8IoYlJ7w%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'way/406235263' => [ // Casabella Dormitel
        'url' => 'https://www.google.com/maps/@7.0710793,125.6059334,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDhuLOArQE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Whq5yjxv5DoIquxhQsPN8IfqHQtvwatgRlVT0hmKJvS73YdwCsk1rROBXKOc6IdRDDAvDiwJ5x8a4oiSQceH3oCWvkm1rGVdM9iLVAf7K53g2vXMEKjP_f-R42S8qmhB3vEFdiEhg%3Dw125-h86-k-no!7i3568!8i2448',
        'label' => 'View photo on Google Maps (Mar 2023)',
    ],
    'way/406213501' => [ // One Palma Gil
        'url' => 'https://www.google.com/maps/@7.0835562,125.6161966,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICyuOy-6gE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WgJbP0pWR5KCm92Gm3aG3JGmRAlbm-HeDzWW6tQp7DeK4rQEmChX6mVXxpS1sm3Zhqdne36KkJDPAyUWkqDNzfKCAmpEeN5i-ynmnrx1uB5KwGia3jFOzMgfXgDs-MLAZUTZkoBEQ%3Dw86-h86-k-no!7i736!8i737',
        'label' => 'View photo on Google Maps (Jan 2021)',
    ],
    'node/11747088289' => [ // Sacred Heart of Jesus Dormitory
        'place_id' => 'ChIJASlAcqVt-TIRwuLfmIZx3E0',
        'url' => 'https://www.google.com/maps/@7.0841915,125.6183496,3a,75y,90t/data=!3m8!1e2!3m6!1sKkjdZNQmE3p-uysUJdPt10x4yftnIsuCYsr5ncBMFZeCjlbD6s7d7NobkIGid4m8!2e9!3e27!6s%2F%2Flh6.googleusercontent.com%2FKkjdZNQmE3p-uysUJdPt10x4yftnIsuCYsr5ncBMFZeCjlbD6s7d7NobkIGid4m8%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'node/10121055718' => [ // Diaz Boarding House
        'url' => 'https://www.google.com/maps/@7.058045,125.6008842,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICO0-r9Aw!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wht-1t9SKJliR_0RqttVmF5L5UvRGESm0m88SxtnR3o2NgaopKE8GulR5TIH3iDuCed4accbwyYbioadnsz8QUOs0lxXcp0gnjJDePH8rtM8iN6JWECO_vchocGAMTBDVjRqzro%3Dw152-h86-k-no!7i1243!8i700',
        'label' => 'View photo on Google Maps (Jun 2022)',
    ],
    'node/6328404185' => [ // Bt Basco Highland Dormitel
        'url' => 'https://www.google.com/maps/@7.101234,125.615886,3a,75y,90t/data=!3m8!1e2!3m6!1s-X_upAXmaoh6ke28nH7zdl5M72qVsCeOder6incVVJj_oV_7bxOWpZTZiauiIqw!2e9!3e27!6s%2F%2Flh6.googleusercontent.com%2F-X_upAXmaoh6ke28nH7zdl5M72qVsCeOder6incVVJj_oV_7bxOWpZTZiauiIqw%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'node/1225345288' => [ // D'JCA Dormitory
        'url' => 'https://www.google.com/maps/@7.0890802,125.6162805,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICay6Gd3wE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhmlVspXfA0mbOPGa8VQJYmwYlieJ77hx7WWyzGv5QOONKzVKNluRhtD64PqQLrKumMjnuo0i8aSoz4ANY2yopZ_F0N4v1csmsgH4vO-fcTME4DrEVO7nVbiLm-96us2NaJkhSKJw%3Dw114-h86-k-no!7i800!8i600',
        'label' => 'View photo on Google Maps (Aug 2016)',
    ],
    'way/406213516' => [ // Nature's Garden
        'url' => 'https://www.google.com/maps/@7.0838792,125.616498,3a,75y,90t/data=!3m8!1e2!3m6!1s4aNet1Wv6SkFx6lS2hFYBtSF-Jpg3Z8Q5UqBjM6leHT4FM1AupYMraFTQqReDEM2!2e9!3e27!6s%2F%2Flh3.googleusercontent.com%2F4aNet1Wv6SkFx6lS2hFYBtSF-Jpg3Z8Q5UqBjM6leHT4FM1AupYMraFTQqReDEM2%3Dw86-h152-k-no!7i2304!8i4096',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'way/178609623' => [ // Diamond Dormitel 89
        'url' => 'https://www.google.com/maps/@7.0546444,125.5652493,3a,75y,90t/data=!3m8!1e2!3m6!1s5DGq9oU62Zl6-LGhGjcxVJuTMFuYNKSu14Q9TdtLChpM-4HOKUg3BhmQH-M-Ksg!2e9!3e27!6s%2F%2Flh5.googleusercontent.com%2F5DGq9oU62Zl6-LGhGjcxVJuTMFuYNKSu14Q9TdtLChpM-4HOKUg3BhmQH-M-Ksg%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Oct 2016)',
    ],
    'way/263153528' => [ // Lydmart School Dormitory
        'url' => 'https://www.google.com/maps/@7.0867601,125.6154133,3a,75y,90t/data=!3m8!1e2!3m6!1slP8YDWHpmdw7Nv1h3nxb31zbsR2jVvCRTbptqpaHrZnJN3bEitNh0los8DHftgkF_Q!2e9!3e27!6s%2F%2Flh5.googleusercontent.com%2FlP8YDWHpmdw7Nv1h3nxb31zbsR2jVvCRTbptqpaHrZnJN3bEitNh0los8DHftgkF_Q%3Dw90-h86-k-no!7i981!8i932',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'way/139536774' => [ // AAA Dormitel
        'place_id' => 'ChIJaQ7ETpht-TIRg6dN55fMLUU',
        'url' => 'https://www.google.com/maps/@7.0741837,125.6187134,3a,75y,90t/data=!3m8!1e2!3m6!1s5qRV7Gcqu8-t2h6ZJUNGrEAcUWwMSGKyS4HMQ2ZkSZKFeE59ou32HLU_VpwRox5S!2e9!3e27!6s%2F%2Flh4.googleusercontent.com%2F5qRV7Gcqu8-t2h6ZJUNGrEAcUWwMSGKyS4HMQ2ZkSZKFeE59ou32HLU_VpwRox5S%3Dw152-h86-k-no!7i4096!8i2304',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'node/13255417517' => [ // AMJ Dormitel
        'url' => 'https://www.google.com/maps/@7.0542318,125.6003752,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICdqKeSEw!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WgYOGyEVuq3_GW6DTQmZleoMcbbnByikdeen2_2KOfDRO7nyPfpkaKmmkzrGCyiwrTo-AktDuPxx_MrXRFmE4OE5VhRtJyt8Vb8vx8TGcdFZ4YwOZG_RRbginY4WdTx8JgKEeQY%3Dw114-h86-k-no!7i8000!8i6000',
        'label' => 'View photo on Google Maps (Feb 2024)',
    ],
    'node/6146854836' => [ // Laud Dormitory
        'url' => 'https://www.google.com/maps/@7.0824964,125.4965314,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDexs72NQ!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WiUH9gtvStZUVgGrH_vRaHsVvxpubwDMP2Gz5FWFEhX2pPI_R0TbMto1RCQPtYo-hIAzuwYgb3pFz-LL9JXn5PYTX2co5rMyiLXZcAHrZPhyr8X6Hsa7Rr5DSMwfKw6RDfl5PnN%3Dw86-h114-k-no!7i3468!8i4624',
        'label' => 'View photo on Google Maps (Oct 2022)',
    ],
    'way/1455370326' => [ // Ricon Residences
        'url' => 'https://www.google.com/maps/@7.0600862,125.6016652,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDSoLC9Eg!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhNdKS88ek2iwPpD6bcO5FBrKdGEzqZqz6vW6-ehONbd4PoapytNvp9tVQU7bAJbFozjpW3RTBxLwHw8MFsnUwFcaxxgUDmxnOQqWmhwYlw0vfcqeKh4z-bgVAW8CPbw7KXnCF_%3Dw226-h86-k-no!7i2050!8i780',
        'label' => 'View photo on Google Maps (Dec 2020)',
    ],
    'way/1341980631' => [ // Upper East Dormitel
        'url' => 'https://www.google.com/maps/@7.0737882,125.6006397,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICHo-qDXg!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wik5tmb1_MZq_tObggK8B60SUcwf-ERCgHjEfXOHvQ4IauIOmFx2-oqR7uY_X_5hvC-fBmQRTxTX4SoZ-VVSgcxvpHm87lpWMqftrmuSZSsBw6hrwwL7gx_bvoecfYy78b7Fv8%3Dw86-h114-k-no!7i3472!8i4640',
        'label' => 'View photo on Google Maps (Sep 2024)',
    ],
    'way/1169539662' => [ // Dream at Bethel Dormitory
        'url' => 'https://www.google.com/maps/@7.0879297,125.4926147,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICam_W4kwE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WjCatWBw7hYuFe8X37vhggqcK3zHOg3Nxaxo-83sFfBftQ_mlWNjm1cH5GFdCnrtIRFTIl80OnDy-a69w-JPfIT7p5qv7JrPZk4NbPIUkWWXTOQZ64solmifge5bqBoudTlqRA2EQ%3Dw86-h152-k-no!7i1152!8i2048',
        'label' => 'View photo on Google Maps (Jun 2017)',
    ],
    'way/648380951' => [ // Petpar's
        'url' => 'https://www.google.com/maps/@7.0719168,125.6027003,3a,75y,90t/data=!3m8!1e2!3m6!1sCb8WAMX8CeKhwfx5huhmYrX9YeLzvM37DUatJWberJGoVD1j02BCHWnKCOIuGuY!2e9!3e27!6s%2F%2Flh6.googleusercontent.com%2FCb8WAMX8CeKhwfx5huhmYrX9YeLzvM37DUatJWberJGoVD1j02BCHWnKCOIuGuY%3Dw86-h152-k-no!7i2304!8i4096',
        'label' => 'View photo on Google Maps (Sep 2016)',
    ],
    'way/543520133' => [ // Psalm Dormitel
        'url' => 'https://www.google.com/maps/@7.0873807,125.4901247,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDEw_m-UA!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WiauU0cxyC4pQc04p_wSpum1KE7fbuwjFT6dfpgOmXUTNWb459Qp5JodW_B1K8Vx2ylm8UaLkGBRM0wUpiLydfdiSVH1nUSZFPEhXTQCPWlMJZVHhhYLIbE3E85nFCn1m3OJGjE%3Dw114-h86-k-no!7i3264!8i2448',
        'label' => 'View photo on Google Maps (Jul 2018)',
    ],
    'way/477428299' => [ // Galicana Residences
        'url' => 'https://www.google.com/maps/@7.0669394,125.6133569,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIC4z7K1OQ!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhQTzPMIEosY9yJPwqa4IGPy9RRDClwRlKCbnA9lr5QhJfQXxN24LqzB6E6h7xZi2INAONJMwYr_4vVs6KF9GpzWDpNm8AgbdGbUxyxw2Knk644nBG-H0mhQ2wvddE9tpuIKlQ%3Dw114-h86-k-no!7i3264!8i2448',
        'label' => 'View photo on Google Maps (Mar 2019)',
    ],
    'way/406213282' => [ // Lola's Dormitel
        'url' => 'https://www.google.com/maps/@7.0841948,125.6150066,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICi6P3lhAE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wj4RlGV2ZJVq4xQNYo3LEXZ_0Q1znAA1Zt4qvNaZuJjHCfdAh4xEAneVC5kD4jOa4l9xsb8uLa6cATP-Q0nt3oKFcgz7QOSB1oiu3icfWi8TXEK25XPiZ0KV-cUn1R283eqyMOk%3Dw114-h86-k-no!7i2048!8i1536',
        'label' => 'View photo on Google Maps (Oct 2020)',
    ],
    'way/275383460' => [ // Red Lion Dormitel
        'url' => 'https://www.google.com/maps/@7.0901756,125.6070053,3a,75y,90t/data=!3m8!1e2!3m6!1sXquTT5LETb38d_QZQ9SMkAIk9E30yPJhrQCnpm2bL3YB_JT1r-YBfzOE_0_OIhDcRA!2e9!3e27!6s%2F%2Flh6.googleusercontent.com%2FXquTT5LETb38d_QZQ9SMkAIk9E30yPJhrQCnpm2bL3YB_JT1r-YBfzOE_0_OIhDcRA%3Dw86-h152-k-no!7i2304!8i4096',
        'label' => 'View photo on Google Maps (Aug 2016)',
    ],
    'node/5203833541' => [ // Our Pad Dormitel
        'url' => 'https://www.google.com/maps/@7.0710711,125.604872,3a,75y,90t/data=!3m8!1e2!3m6!1sCIABIhA0epUaoD4Xqf5rtAWbqRYh!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wg4vdGuAE5PMxtPhsmVjyRkXApg2e5ESx_UsXa5lHCy6fcJTl3nxvTSrocZJkv115hmzZW0ZzlRkRZVyMqveZR5uc-wyfWLCSEyM5w13dJ5amdqNLMSU4XY5CwZSkVp4dZ-LFfTHHfPjABL%3Dw188-h86-k-no!7i4096!8i1872',
        'label' => 'View photo on Google Maps (Oct 2025)',
    ],
    'node/1274044081' => [ // My Pad
        'url' => 'https://www.google.com/maps/@7.0689069,125.6132915,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICk_dbmpwE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WjjcbPDc8xHEunGsTqgQrSjLQ33T1_XxeurtdEJ29DqP61t1mmQpojk_rvBC6kH9w6pehM-fkKRkE7XRSUpnj6QxyaXeyUy9aikblr19THFnw1dD0I1s_1MMS2oluwYA5y4LylI4A%3Dw114-h86-k-no!7i4160!8i3120',
        'label' => 'View photo on Google Maps (Feb 2019)',
    ],
    'node/1273120826' => [ // Macy Esperanza Dormitel
        'url' => 'https://www.google.com/maps/@7.085883,125.6098574,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIC8tbzmigE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wi1vOgBvh3Y1th0whxEiqFp0dF1KN45XIoKoAkgyEQKwsTnkbdNDoSJJojp4lVThFJ47qQ4wiZeXanhcaHtK6hDWZf4MaZyYmm6gCMZOF09NZQ83KYfsal7lvRaomwH3-Re5gNCRg%3Dw86-h114-k-no!7i3864!8i5152',
        'label' => 'View photo on Google Maps (Sep 2017)',
    ],
    'node/1247183759' => [ // Shade Jade Dorm
        'place_id' => 'ChIJA1ilQaBt-TIRwatgN2uHOYQ',
        'url' => 'https://www.google.com/maps/@7.0782496,125.6109009,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDGs5nPpQE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wjuq1JOZjykMhpG7XjsloHu2FdwUkjmjJjSMatesjDEolF_NbKJ_yNKEPRUnwT5lqcpMSLPblx2bAZxV4j5nFr3A8MaUnNuULa2sfq5HTf0IMh0nGtE4M5_JlbbUX4U3HgpnmFGvA%3Dw86-h186-k-no!7i1840!8i4000',
        'label' => 'View photo on Google Maps (Dec 2021)',
    ],
    'node/1242823570' => [ // KJS Ladies Dormitory
        'url' => 'https://www.google.com/maps/@7.0676207,125.6141185,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgID4uPubcA!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhQ1HVwcMym7haXNKLOZupd5jGZqPYJHJp0FnGuuKx1Cfy09XriWan4bFUbRhx0O7dmd_BWVptHYSWJIwVcjgOCZzamj_uTC_7W0eLlpm-tfPMHQBo2P9d5CLzjI_C3qHTHL3A%3Dw86-h127-k-no!7i1207!8i1792',
        'label' => 'View photo on Google Maps (Mar 2018)',
    ],
    'node/1240857047' => [ // Carl's Ladies Dormitory
        'place_id' => 'ChIJt02gxKNt-TIRieO7fj6qvX4',
        'url' => 'https://www.google.com/maps/@7.0794031,125.6158564,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDju-SU1gE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wg2lOx5zLbdRUbE4fEl8IClINqS7QqRfi7Uj4Wc53DullvNy-dbfU44u07S2vovZvILCLSIVV-QPOiJh3VOTCfNxlSGn7Z16V0_1eGeIao26GGss-34BM1BrU28hR4Q6VZ9Z4_u%3Dw86-h114-k-no!7i4284!8i5712',
        'label' => 'View photo on Google Maps (May 2024)',
    ],
    'way/542686876' => [ // APP UPAD Dormitory
        'place_id' => 'ChIJ92peCz4S-TIR5LwQ_sdvTbI',
        'url' => 'https://www.google.com/maps/@7.0878654,125.4949003,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDV7KiMiwE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WigqWhsbs3GXPpWHEcVuGL-9LEEudpoEdz9s0iFzJN8ehSP1uk4uqDjDImCRw8EIM7DoxvQCTJEDPktiZ-gCTAGTYydWHQ9X2-JIBCwH53n7LiJ6HbBqNJV1TOFhsAjpwJvjvZK%3Dw114-h86-k-no!7i4000!8i3000',
        'label' => 'View photo on Google Maps (Dec 2023)',
    ],
    'node/13294532637' => [ // Sampaguita Dormitel
        'place_id' => 'ChIJ-5ERzTep-TIR6GrlX4d5vq0',
        'url' => 'https://www.google.com/maps/@6.9304727,125.3358262,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDe5emhJw!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wh3jcttNfAsjcx3EWcDjCYXeijYKf9AKkVrue9woCj3NDApUhLW3N0SO1YTTXo3gGC0vSxWcbZHMzHrOuzRmd3AMMfPLi4VRUZga8gW_JA-L3WCBC1PkZuCDd66CxVLHihJOpyJ%3Dw86-h190-k-no!7i1816!8i4032',
        'label' => 'View photo on Google Maps (Oct 2022)',
    ],
    'node/8226429919' => [ // DMEMS Dormitory
        'place_id' => 'ChIJ-6C-up5t-TIRjbRFUNzJJCQ',
        'url' => 'https://www.google.com/maps/@7.0725663,125.6142677,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDE2f-7xgE!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WjfR6Wv5qHdf6hTaC1z0TEea9HVyrUXm3CYf1gh1bke9GwgSyhYBZqjZJfaZi5QEmbDKAJ3UjQuizmGE4xQVvNGNKEkVvFAlbvU43MkqWzq6AWOf6v9prgIKOhmDDvel7BaNNV6Og%3Dw86-h114-k-no!7i3120!8i4160',
        'label' => 'View photo on Google Maps (Jun 2019)',
    ],
    'node/1237294873' => [ // The Housemates Dormitory & Inn
        'place_id' => 'ChIJCz42QD9s-TIRadwQANehwi0',
        'url' => 'https://www.google.com/maps/@7.1071814,125.6326607,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgICp-9rNIA!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WjFT7oN7S2k1wKkz-vU9IZMOlXgoxVK0Nr1IXAhe6zPBqZrVz3UlkGjf1KxdXy9VSHy56amx5v1iiOl4Ul3nChhOY3DX7TPGQBTpoScTm6VOX6P6n7FHyoyWHz0j3M6B1rwaZfn%3Dw86-h114-k-no!7i3024!8i4032',
        'label' => 'View photo on Google Maps (Aug 2023)',
    ],
    'node/1226715475' => [ // Casa Lestary Coed Dormitory
        'place_id' => 'ChIJ45Ofol1t-TIR1S0Bm2GHpb0',
        'url' => 'https://www.google.com/maps/@7.0673264,125.6167137,3a,75y,90t/data=!3m8!1e2!3m6!1sCIABIhAUXIPmhOxjPDc1qGNoGBqN!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8WhAVXPHGEakn1yX6aBz4A_VEWZT0qBBiaHV7qVtb0KzADTiCPFqqfHYSXRwKK8CKdpq5QOiJxNLQEpyTf0MO5TVlMScF2zNX6_7gdWuaBqIH6w2Ijx-HW4P7YC1ZIpa1a8U_AtQKEF_4HqM%3Dw114-h86-k-no!7i2048!8i1536',
        'label' => 'View photo on Google Maps (Jan 2026)',
    ],
    'way/406214330' => [ // Last Casitas Inn & Dormitory
        'place_id' => 'ChIJfbXOeaZt-TIRmUvnNraykiw',
        'url' => 'https://www.google.com/maps/@7.0834722,125.6146368,3a,75y,90t/data=!3m8!1e2!3m6!1sCIHM0ogKEICAgIDRmtOvSA!2e10!3e12!6shttps:%2F%2Flh3.googleusercontent.com%2Fgrass-cs%2FAL4_8Wj9gdCdAMWmr5Y68c_KGuTX38XMeZjh0n6neWaDMEEadx5Yvyj1MEsWkPw1IjA-qDL3dVaTMcFquKvXagRx068n7jeDDrP8YQWz7NtS2BsxFP4aDtj81_fB7a2lwl-cTzNw5GQ%3Dw86-h114-k-no!7i3072!8i4080',
        'label' => 'View photo on Google Maps (Apr 2023)',
    ],
];
