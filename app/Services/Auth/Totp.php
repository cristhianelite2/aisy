<?php

namespace App\Services\Auth;

/** Códigos de un solo uso por tiempo (RFC 6238: SHA-1, 6 dígitos, 30 s), compatibles con apps de autenticación. */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public static function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        $key = '';
        foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $byte) {
            $key .= chr(bindec($byte));
        }

        $hash = hash_hmac('sha1', pack('J', $step), $key, true);
        $number = unpack('N', substr($hash, ord($hash[19]) & 0x0F, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Devuelve el intervalo que coincidió (±30 s) o null. Los intervalos ya usados se rechazan. */
    public static function verify(string $secret, string $code, ?int $lastStep = null): ?int
    {
        $now = intdiv(now()->timestamp, 30);

        foreach ([$now - 1, $now, $now + 1] as $step) {
            if ($step > (int) $lastStep && hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }
}
