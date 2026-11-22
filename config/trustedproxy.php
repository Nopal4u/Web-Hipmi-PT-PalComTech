<?php

return [
    /*
     * Dibaca dari environment saat config:cache dijalankan, sehingga nilai
     * tetap tersedia walaupun Laravel tidak memuat .env saat runtime.
     */
    'proxies' => env('TRUSTED_PROXIES', ''),
];
