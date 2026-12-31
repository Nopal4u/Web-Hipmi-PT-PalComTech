<?php

return [
    /*
     * Nilai seed dibaca lewat config('hipmi.seed.*') agar tetap tersedia
     * setelah config:cache.
     */
    'seed' => [
        'admin_password' => env('SEED_ADMIN_PASSWORD'),
        'whatsapp'       => env('SITE_WHATSAPP', ''),
        'email'          => env('SITE_EMAIL', ''),
    ],

    /* Batas idle sesi panel admin (menit) sebelum dipaksa login ulang. */
    'admin_idle_timeout' => (int) env('ADMIN_IDLE_TIMEOUT', 30),

    /* Batas keras daftar publik; tidak ada paginasi/load-more saat ini. */
    'public_list_limit' => 200,
];
