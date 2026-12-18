<?php

return [
    /*
    | Lokalisasi default dan yang didukung untuk situs.
    */
    'default_locale' => env('APP_LOCALE', 'id'),

    'supported_locales' => ['id', 'en'],

    /*
    | Ukuran maksimal teks per permintaan API MyMemory.
    | MyMemory membatasi ukuran query per request, jadi teks dipecah.
    */
    'max_chunk' => 400,

    'mymemory' => [
        'url' => env('MYMEMORY_URL', 'https://api.mymemory.translated.net/get'),
        /*
        | Email opsional. Membuat akun MyMemory bisa menaikkan kuota harian.
        | Kosongkan kalau tidak mau pakai email.
        */
        'email' => env('MYMEMORY_EMAIL'),
    ],
];