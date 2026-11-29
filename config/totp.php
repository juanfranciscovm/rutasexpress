<?php
declare(strict_types=1);

function totp_base32_decode(string $b32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32));
    $bits = '';
    for ($i = 0; $i < strlen($b32); $i++) {
        $val = strpos($alphabet, $b32[$i]);
        if ($val === false) continue;
        $bits .= str_pad(dec_base_convert((string)$val, 10, 2), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
        $out .= chr(bindec(substr($bits, $i, 8)));
    }
    return $out;
}

function dec_base_convert(string $num, int $from, int $to): string {
    // simple for small ints
    return base_convert($num, $from, $to);
}

function totp_generate_secret(int $length = 20): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    $bytes = random_bytes($length);
    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[ord($bytes[$i]) % 32];
    }
    return $secret;
}

function totp_code(string $secret, ?int $timeSlice = null): string {
    if ($timeSlice === null) $timeSlice = (int) floor(time() / 30);
    $secretKey = totp_base32_decode($secret);
    $time = pack('N*', 0) . pack('N*', $timeSlice);
    $hm = hash_hmac('sha1', $time, $secretKey, true);
    $offset = ord(substr($hm, -1)) & 0x0F;
    $hashpart = substr($hm, $offset, 4);
    $value = unpack('N', $hashpart)[1] & 0x7FFFFFFF;
    return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_verify(string $secret, string $code, int $window = 1): bool {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return false;
    $slice = (int) floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(totp_code($secret, $slice + $i), $code)) return true;
    }
    return false;
}

function totp_otpauth_url(string $secret, string $email): string {
    $issuer = rawurlencode(APP_NAME);
    $label = rawurlencode(APP_NAME . ':' . $email);
    return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&digits=6&period=30";
}
