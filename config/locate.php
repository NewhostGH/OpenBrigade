<?php

// Locate a member on request through OwnTracks (#122, docs/admin/geolocation.md).
return [
    // Store pages sent in the first message.
    'app_ios' => env('OB_OWNTRACKS_IOS', 'https://apps.apple.com/app/owntracks/id692424691'),
    'app_android' => env('OB_OWNTRACKS_ANDROID', 'https://play.google.com/store/apps/details?id=org.owntracks.android'),
    // Longest window a manager may ask for, in hours.
    'max_hours' => (int) env('OB_LOCATE_MAX_HOURS', 72),
];
