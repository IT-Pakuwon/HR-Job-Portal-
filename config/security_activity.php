<?php

return [
    'geolite_city' => env('GEOLITE_CITY_PATH', storage_path('app/geoip/GeoLite2-City.mmdb')),
    'geolite_asn' => env('GEOLITE_ASN_PATH', storage_path('app/geoip/GeoLite2-ASN.mmdb')),
];
