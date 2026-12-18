<?php

use App\Services\TranslationService;

if (! function_exists('tr')) {
    /**
     * Terjemahkan teks ke locale aplikasi.
     *
     * Pakai di view: {{ tr('Teks statis') }} atau {{ tr($model->name) }}.
     * Hasil disimpan cache; bila gagal, teks asli tetap tampil.
     */
    function tr(?string $text, ?string $target = null): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        return app(TranslationService::class)->translate($text, $target);
    }
}