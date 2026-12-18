<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TranslationService
{
    /**
     * Terjemahkan teks ke locale target dengan cache.
     *
     * Fallback ke teks asli bila API gagal, kuota habis, atau teks bukan
     * yang perlu diterjemahkan. Halaman tidak boleh gagal karena translasi.
     */
    public function translate(?string $text, ?string $target = null): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $target = $target ?: app()->getLocale();
        $supported = config('translations.supported_locales', ['id', 'en']);

        if (! in_array($target, $supported, true)) {
            $target = config('translations.default_locale', 'id');
        }

        $text = trim($text);

        if ($this->shouldSkip($text)) {
            return $text;
        }

        $source = $this->detectSource($text);

        if ($source === $target) {
            return $text;
        }

        $cacheKey = 'tr:'.sha1($source.'|'.$target.'|'.$text);

        return Cache::remember(
            $cacheKey,
            now()->addDays(30),
            function () use ($text, $source, $target) {
                return $this->translateWithChunks($text, $source, $target) ?? $text;
            }
        );
    }

    /**
     * Deteksi bahasa sumber dengan perkataan fungsi.
     * Cukup untuk teks UI; bukan deteksi bahasa yang presisi.
     */
    protected function detectSource(string $text): string
    {
        $words = preg_split('/\s+/u', strtolower($text)) ?: [];
        $words = array_filter($words, fn ($word) => preg_match('/^[a-z]+$/', $word) === 1);

        $indonesian = ['dan', 'yang', 'dengan', 'untuk', 'ini', 'itu', 'adalah', 'dari', 'kami', 'kita', 'anda', 'satu', 'lagi', 'sudah', 'saya', 'mau', 'ingin', 'sekarang', 'daftar', 'kelas', 'program', 'jadwal', 'hari', 'jam', 'pusat', 'kebugaran', 'muslimah', 'gym', 'private', 'selamat', 'belum', 'tersedia', 'pakai', 'paket', 'harga', 'perjalanan', 'gaya', 'hidup', 'aktif', 'produktif', 'syariat', 'islami', 'privasi', 'keamanan', 'kenyamanan', 'kualitas', 'fitur', 'gratis', 'menggunakan', 'dapat'];

        $english = ['the', 'and', 'for', 'with', 'this', 'that', 'are', 'will', 'your', 'our', 'from', 'you', 'have', 'can', 'more', 'we', 'not', 'join', 'now', 'learn', 'about', 'contact', 'gallery', 'programs', 'package', 'pricing', 'schedule', 'classes', 'trainer', 'best', 'fitness', 'health', 'start', 'get', 'book', 'unlimited', 'sessions', 'exclusive', 'visit', 'time', 'date', 'place', 'space', 'committed', 'real', 'change', 'meaningful', 'why', 'choose', 'us', 'vision', 'mission', 'real', 'genuine'];

        $idCount = 0;
        $enCount = 0;

        foreach ($words as $word) {
            if (in_array($word, $indonesian, true)) {
                $idCount++;
            }
            if (in_array($word, $english, true)) {
                $enCount++;
            }
        }

        if ($idCount > $enCount) {
            return 'id';
        }

        if ($enCount > $idCount) {
            return 'en';
        }

        // Kalau ambigu, pakai default konfigurasi (umumnya ID)
        return config('translations.default_locale', 'id');
    }

    /**
     * Balikan false kalau teks ini bukan kandidat terjemahan.
     */
    protected function shouldSkip(string $text): bool
    {
        if (strlen($text) < 3) {
            return true;
        }

        if (preg_match('/^[\d\s.,:%+\-RpRp\/]+$/', $text) === 1) {
            return true;
        }

        if (preg_match('/\b(https?:\/\/|www\.)\S+/i', $text) === 1) {
            return true;
        }

        if (preg_match('/[\@\/\\-]+[\@\/\\-]/', $text) === 1 && strpos($text, ' ') === false) {
            return true;
        }

        return false;
    }

    protected function translateWithChunks(string $text, string $source, string $target): ?string
    {
        $parts = preg_split(
            '/(\s*\n\s*|(?<=[.!?])\s+)/u',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        ) ?: [];

        $result = '';

        foreach ($parts as $part) {
            if (preg_match('/^\s*$/', $part) === 1) {
                $result .= $part;
                continue;
            }

            if (strlen($part) > (int) config('translations.max_chunk', 400)) {
                $buffer = '';

                foreach (preg_split('/(?<=\s)/u', $part, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                    if ($buffer !== '' && strlen($buffer.$word) > (int) config('translations.max_chunk', 400)) {
                        $translated = $this->translateChunk($buffer, $source, $target);

                        if ($translated === null) {
                            return null;
                        }

                        $result .= $translated;
                        $buffer = $word;
                        continue;
                    }

                    $buffer .= $word;
                }

                if ($buffer !== '') {
                    $translated = $this->translateChunk($buffer, $source, $target);

                    if ($translated === null) {
                        return null;
                    }

                    $result .= $translated;
                }

                continue;
            }

            $translated = $this->translateChunk($part, $source, $target);

            if ($translated === null) {
                return null;
            }

            $result .= $translated;
        }

        return $result;
    }

    protected function translateChunk(string $text, string $source, string $target): ?string
    {
        $text = trim($text);

        if ($text === '') {
            return $text;
        }

        try {
            $query = [
                'q' => $text,
                'langpair' => $source.'|'.$target,
            ];

            if (! empty(config('translations.mymemory.email'))) {
                $query['de'] = config('translations.mymemory.email');
            }

            $response = Http::timeout(8)->get(config('translations.mymemory.url'), $query);

            if (! $response->ok()) {
                return null;
            }

            $json = $response->json();

            if ((int) ($json['responseStatus'] ?? 0) !== 200) {
                return null;
            }

            $translated = $json['responseData']['translatedText'] ?? null;

            if (! is_string($translated) || trim($translated) === '') {
                return null;
            }

            return trim($translated);
        } catch (\Throwable $e) {
            return null;
        }
    }
}