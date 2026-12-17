<?php

if (!function_exists('generate_uuidv7')) {
    /**
     * Generate UUID v7 (RFC 9562 Section 5.7) dengan monotonic counter 12-bit (rand_a)
     * sehingga pemanggilan beruntun dalam milidetik yang sama tetap terurut ketat.
     */
    function generate_uuidv7(): string
    {
        static $lastMs = 0.0;
        static $seq    = 0;

        // Gunakan float (IEEE 754 53-bit exact) agar aman di PHP 32-bit maupun 64-bit
        $ms = floor(microtime(true) * 1000.0);

        if ($ms > $lastMs) {
            $lastMs = $ms;
            $seq    = random_int(0, 0x03ff);
        } else {
            ++$seq;
            if ($seq > 0x0fff) {
                $lastMs += 1.0;
                $seq = 0;
            }
        }

        // 48-bit big-endian Unix timestamp in milliseconds (tanpa >> 32 agar aman di 32-bit)
        $high16 = (int) floor($lastMs / 4294967296.0);
        $rem32  = $lastMs - ($high16 * 4294967296.0);
        $mid16  = (int) floor($rem32 / 65536.0);
        $low16  = (int) fmod($rem32, 65536.0);

        $timeBytes = pack('n3', $high16 & 0xffff, $mid16 & 0xffff, $low16 & 0xffff);

        // Version 7 (0111) + 12-bit monotonic sequence (rand_a)
        $verAndSeq = chr(0x70 | (($seq >> 8) & 0x0f)) . chr($seq & 0xff);

        // Variant 10xx + 62-bit random (rand_b)
        $randB    = random_bytes(8);
        $randB[0] = chr((ord($randB[0]) & 0x3f) | 0x80);

        $bytes = $timeBytes . $verAndSeq . $randB;

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

if (!function_exists('uuidv7')) {
    /**
     * Alias untuk generate_uuidv7()
     */
    function uuidv7(): string
    {
        return generate_uuidv7();
    }
}

if (!function_exists('is_valid_uuidv7')) {
    /**
     * Validasi format string UUID v7 sesuai RFC 9562
     */
    function is_valid_uuidv7(string $value): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $value
        );
    }
}
