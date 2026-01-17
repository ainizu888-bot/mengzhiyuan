<?php

return [
    'direct_max' => (int) env('INVITE_DIRECT_MAX', 5),
    'platform_unlimited' => (bool) env('INVITE_PLATFORM_UNLIMITED', true),
    'platform_user_id' => (int) env('PLATFORM_USER_ID', 1),
];

