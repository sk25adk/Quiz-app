<?php

define('SMTP_HOST', getenv('QUIZ_SMTP_HOST') ?: '');
define('SMTP_PORT', (int)(getenv('QUIZ_SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('QUIZ_SMTP_USER') ?: '');
define('SMTP_PASS', getenv('QUIZ_SMTP_PASS') ?: '');
define('MAIL_FROM_ADDRESS', getenv('QUIZ_MAIL_FROM') ?: '');
define('MAIL_FROM_NAME', getenv('QUIZ_MAIL_NAME') ?: 'QuizVerse');
define('MAIL_FALLBACK', true);

function mailConfig() {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $from = MAIL_FROM_ADDRESS !== '' ? MAIL_FROM_ADDRESS : ('no-reply@' . preg_replace('/[^a-zA-Z0-9.-]/', '', $host));
    return [
        'host'      => SMTP_HOST,
        'port'      => SMTP_PORT,
        'user'      => SMTP_USER,
        'pass'      => SMTP_PASS,
        'from'      => $from,
        'from_name' => MAIL_FROM_NAME,
        'fallback'  => MAIL_FALLBACK,
    ];
}

function qvSmtpRead($conn) {
    $lines = [];
    while (!feof($conn)) {
        $line = fgets($conn, 1024);
        if ($line === false) break;
        $lines[] = $line;
        if (strlen($line) >= 4 && $line[3] === ' ') break;
        if (strlen($line) < 4) break;
    }
    $text = implode('', $lines);
    $code = $lines ? substr(trim($lines[0]), 0, 3) : '';
    return ['code' => $code, 'text' => $text];
}

function qvSmtpExpect($conn, $ok) {
    $r = qvSmtpRead($conn);
    if (!in_array($r['code'], $ok, true)) {
        throw new Exception('SMTP ' . $r['code'] . ': ' . trim($r['text']));
    }
    return $r;
}

function qvSmtpCmd($conn, $cmd, $ok = ['250']) {
    if (substr($cmd, -2) !== "\r\n") $cmd .= "\r\n";
    fwrite($conn, $cmd);
    return qvSmtpExpect($conn, $ok);
}

function qvSmtpRaw($conn, $raw, $ok = ['250']) {
    fwrite($conn, $raw);
    return qvSmtpExpect($conn, $ok);
}

function qvDotStuff($s) {
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = str_replace("\n", "\r\n", $s);
    if (substr($s, -2) !== "\r\n") $s .= "\r\n";
    $lines = explode("\r\n", $s);
    foreach ($lines as $i => $line) {
        if (isset($line[0]) && $line[0] === '.') $lines[$i] = '.' . $line;
    }
    return implode("\r\n", $lines);
}

function sendMail($to, $subject, $htmlBody, $textBody) {
    $cfg = mailConfig();
    $boundary = '=_qv_' . bin2hex(random_bytes(8));

    $textPart = str_replace(["\r\n", "\r"], "\n", $textBody);
    $htmlPart = str_replace(["\r\n", "\r"], "\n", $htmlBody);
    $textPart = str_replace("\n", "\r\n", rtrim($textPart, "\r\n")) . "\r\n";
    $htmlPart = str_replace("\n", "\r\n", rtrim($htmlPart, "\r\n")) . "\r\n";

    $body = "--$boundary\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $textPart
        . "--$boundary\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $htmlPart
        . "--$boundary--\r\n";

    $host = parse_url($cfg['from'], PHP_URL_HOST) ?: 'localhost';
    $headers = 'From: ' . mb_encode_mimeheader($cfg['from_name'], 'UTF-8') . ' <' . $cfg['from'] . ">\r\n"
        . 'To: ' . $to . "\r\n"
        . 'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8') . "\r\n"
        . 'MIME-Version: 1.0' . "\r\n"
        . 'Content-Type: multipart/alternative; boundary="' . $boundary . '"' . "\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . preg_replace('/[^A-Za-z0-9.-]/', '', $host) . ">\r\n";

    if ($cfg['host'] !== '' && $cfg['user'] !== '') {
        $port = (int)$cfg['port'];
        $scheme = $port === 465 ? 'ssl' : 'tcp';
        $conn = @stream_socket_client($scheme . '://' . $cfg['host'] . ':' . $port, $errno, $errstr, 20);
        if (!$conn) return [false, 'Unable to connect to SMTP server: ' . $errstr];
        stream_set_timeout($conn, 20);
        try {
            qvSmtpExpect($conn, ['220']);
            $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
            qvSmtpCmd($conn, $ehlo, ['250']);
            if ($port === 587) {
                qvSmtpCmd($conn, 'STARTTLS', ['220']);
                if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new Exception('TLS negotiation failed');
                }
                qvSmtpExpect($conn, ['220']);
                qvSmtpCmd($conn, $ehlo, ['250']);
            }
            qvSmtpCmd($conn, "AUTH LOGIN\r\n", ['334']);
            qvSmtpCmd($conn, base64_encode($cfg['user']) . "\r\n", ['334']);
            qvSmtpCmd($conn, base64_encode($cfg['pass']) . "\r\n", ['235']);
            qvSmtpCmd($conn, 'MAIL FROM:<' . $cfg['from'] . ">\r\n", ['250']);
            qvSmtpCmd($conn, 'RCPT TO:<' . $to . ">\r\n", ['250', '251']);
            qvSmtpCmd($conn, 'DATA\r\n', ['354']);
            qvSmtpRaw($conn, qvDotStuff($headers . $body) . ".\r\n", ['250']);
            qvSmtpCmd($conn, 'QUIT\r\n', ['221']);
            fclose($conn);
            return [true, null];
        } catch (Exception $e) {
            fclose($conn);
            return [false, $e->getMessage()];
        }
    }

    if ($cfg['fallback']) {
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers);
        return $ok ? [true, null] : [false, 'mail() failed. Configure SMTP settings in config/mail.php.'];
    }

    return [false, 'SMTP is not configured. Set QUIZ_SMTP_HOST/USER/PASS or edit config/mail.php.'];
}