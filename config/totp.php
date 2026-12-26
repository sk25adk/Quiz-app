<?php
function totp_base32_encode(string $bytes): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = 0;
    $value = 0;
    $out = '';
    $len = strlen($bytes);
    for ($i = 0; $i < $len; $i++) {
        $value = ($value << 8) | ord($bytes[$i]);
        $bits += 8;
        while ($bits >= 5) {
            $out .= $alphabet[($value >> ($bits - 5)) & 31];
            $bits -= 5;
        }
    }
    if ($bits > 0) {
        $out .= $alphabet[($value << (5 - $bits)) & 31];
    }
    return $out;
}

function totp_base32_decode(string $input): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $input = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $input));
    $bits = 0;
    $value = 0;
    $out = '';
    $len = strlen($input);
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos($alphabet, $input[$i]);
        if ($pos === false) continue;
        $value = ($value << 5) | $pos;
        $bits += 5;
        if ($bits >= 8) {
            $out .= chr(($value >> ($bits - 8)) & 255);
            $bits -= 8;
        }
    }
    return $out;
}

function totp_hotp(string $secret, int $counter, int $digits = 6): string {
    $hash = hash_hmac('sha1', pack('N2', 0, $counter), $secret, true);
    $offset = ord($hash[19]) & 0x0F;
    $value = ((ord($hash[$offset]) & 0x7F) << 24)
        | (ord($hash[$offset + 1]) << 16)
        | (ord($hash[$offset + 2]) << 8)
        | ord($hash[$offset + 3]);
    $code = $value % (10 ** $digits);
    return str_pad((string)$code, $digits, '0', STR_PAD_LEFT);
}

function totp_current(string $secret, int $digits = 6): string {
    return totp_hotp($secret, intdiv(time(), 30), $digits);
}

function totp_verify(string $secret, string $code, int $window = 1): bool {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return false;
    $counter = intdiv(time(), 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(totp_hotp($secret, $counter + $i), $code)) return true;
    }
    return false;
}

function totp_uri(string $secret, string $account, string $issuer = 'QuizVerse'): string {
    $label = rawurlencode($issuer) . ':' . rawurlencode($account);
    return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
}

function generate_backup_codes(int $count = 8): array {
    $codes = [];
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($i = 0; $i < $count; $i++) {
        $code = '';
        for ($j = 0; $j < 10; $j++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $codes[] = substr($code, 0, 5) . '-' . substr($code, 5);
    }
    return $codes;
}