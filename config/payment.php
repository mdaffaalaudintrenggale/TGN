<?php

$midtransProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Snap (opsional)
    |--------------------------------------------------------------------------
    |
    | Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY untuk mengaktifkan
    | pembayaran otomatis (QRIS, e-wallet, kartu, VA) lewat Midtrans Snap.
    | Kosongkan bila hanya memakai QRIS manual dan transfer bank.
    |
    */

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => $midtransProduction,
        'snap_url' => env('MIDTRANS_SNAP_URL')
            ?: ($midtransProduction ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com'),
        'timeout' => (int) env('MIDTRANS_TIMEOUT', 15),
    ],

];
