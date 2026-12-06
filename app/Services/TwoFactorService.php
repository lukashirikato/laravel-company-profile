<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class TwoFactorService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 16): string
    {
        $bytes = random_bytes((int) ceil($length * 5 / 8));
        $bits = '';

        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $secret = '';

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                break;
            }

            $secret .= self::ALPHABET[bindec($chunk)];
        }

        return substr($secret, 0, $length);
    }

    public function otpauthUri(User $user, string $secret): string
    {
        $issuer = rawurlencode($user->twoFactorIssuer());
        $account = rawurlencode($user->twoFactorAccountName());

        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if (! preg_match('/^\d{6}$/', (string) $code)) {
            return false;
        }

        $counter = (int) floor(time() / 30);
        $key = $this->base32Decode($secret);

        if ($key === '') {
            return false;
        }

        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->hotp($key, $counter + $i), $code)) {
                return true;
            }
        }

        return false;
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $code = trim($code);

        if ($this->verifyCode((string) $user->two_factor_secret, $code)) {
            return true;
        }

        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $codes = $user->two_factor_recovery_codes ?: [];

        foreach ($codes as $index => $candidate) {
            $candidateNormalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $candidate));

            if ($candidateNormalized !== '' && hash_equals($candidateNormalized, $normalized)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function enable(User $user, string $secret, string $code): array
    {
        if (! $this->verifyCode($secret, $code)) {
            return [];
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $recoveryCodes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4) . '-' . Str::random(4));
        }

        return $codes;
    }

    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $codes;
    }

    public function sessionKey(User $user): string
    {
        return 'two_factor_verified_user_' . $user->getKey();
    }

    private function hotp(string $key, int $counter): string
    {
        $binary = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binary, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));

        if ($secret === '') {
            return '';
        }

        $bits = '';

        foreach (str_split($secret) as $character) {
            $position = strpos(self::ALPHABET, $character);

            if ($position === false) {
                continue;
            }

            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $output = '';

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}
