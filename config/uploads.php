<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Driver
    |--------------------------------------------------------------------------
    |
    | "local" stores files under public/uploads for local development. Use
    | "supabase" on Vercel so uploads survive instance restarts and are
    | shared between all function instances through Supabase Storage.
    |
    */

    'driver' => env('UPLOAD_DRIVER', 'local'),

    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'service_role_key' => env('SUPABASE_SERVICE_ROLE_KEY'),
        'bucket' => env('SUPABASE_BUCKET', 'gelombang-run'),
        'timeout' => (int) env('SUPABASE_TIMEOUT', 20),
    ],

];
