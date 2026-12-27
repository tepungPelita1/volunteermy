<?php

// WebSocket (Reverb) for the real-time bell. Laravel's own defaults cover everything not listed here.
return [

    // "reverb" turns the real-time bell on. Anything else: the bell only updates on refresh.
    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),

            // Laravel -> Reverb
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            // Do not keep the admin waiting when Reverb is off (seconds)
            'client_options' => ['connect_timeout' => 1, 'timeout' => 3],

            // Browser -> Reverb. Different from the above only when Reverb sits behind a public domain.
            'browser' => [
                'host' => env('REVERB_BROWSER_HOST', env('REVERB_HOST', '127.0.0.1')),
                'port' => env('REVERB_BROWSER_PORT', env('REVERB_PORT', 8080)),
                'scheme' => env('REVERB_BROWSER_SCHEME', env('REVERB_SCHEME', 'http')),
            ],
        ],

    ],

];
