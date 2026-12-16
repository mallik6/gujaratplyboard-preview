<?php
/**
 * Lightweight SMTP mailer with TLS/SSL support.
 * Falls back to PHP mail() if no SMTP host is configured.
 */
declare(strict_types=1);

function sendMail(PDO $db, string $to, string $subject, string $textBody, string $htmlBody = ''): bool {
    $s = getSettings($db);
    if (!empty($s['smtp_host'])) {
        return smtpSend(
            host:       $s['smtp_host'],
            port:       (int)($s['smtp_port'] ?? 587),
            user:       $s['smtp_user'] ?? '',
            pass:       $s['smtp_pass'] ?? '',
            enc:        $s['smtp_encryption'] ?? 'tls',
            fromEmail:  $s['smtp_from_email'] ?? 'noreply@gujaratplyboard.com',
            fromName:   $s['smtp_from_name']  ?? 'GPI Website',
            to:         $to,
            subject:    $subject,
            text:       $textBody,
            html:       $htmlBody
        );
    }
    // fallback: PHP mail()
    $from = ($s['smtp_from_name'] ?? 'GPI Website') . ' <' . ($s['smtp_from_email'] ?? 'noreply@gujaratplyboard.com') . '>';
    $headers  = "From: $from\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    if ($htmlBody) {
        $boundary = md5(uniqid('', true));
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $body  = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$textBody\r\n";
        $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$htmlBody\r\n--$boundary--";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body = $textBody;
    }
    return mail($to, $subject, $body, $headers);
}

function smtpSend(
    string $host, int $port, string $user, string $pass, string $enc,
    string $fromEmail, string $fromName,
    string $to, string $subject, string $text, string $html
): bool {
    $timeout = 10;

    // Connect
    $scheme = match($enc) {
        'ssl'   => 'ssl://',
        default => '',
    };
    $errno = $errstr = null;
    $sock = @fsockopen($scheme . $host, $port, $errno, $errstr, $timeout);
    if (!$sock) {
        error_log("SMTP connect failed [$errno]: $errstr");
        return false;
    }
    stream_set_timeout($sock, $timeout);

    function smtpRead($s): string {
        $out = '';
        while ($line = fgets($s, 515)) {
            $out .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $out;
    }
    function smtpCmd($s, string $cmd): string {
        fwrite($s, $cmd . "\r\n");
        return smtpRead($s);
    }

    smtpRead($sock); // server greeting
    $r = smtpCmd($sock, 'EHLO ' . gethostname());

    // STARTTLS for TLS connections
    if ($enc === 'tls') {
        smtpCmd($sock, 'STARTTLS');
        if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($sock);
            error_log('SMTP STARTTLS failed');
            return false;
        }
        smtpCmd($sock, 'EHLO ' . gethostname());
    }

    // AUTH LOGIN
    smtpCmd($sock, 'AUTH LOGIN');
    smtpCmd($sock, base64_encode($user));
    $r = smtpCmd($sock, base64_encode($pass));
    if (!str_starts_with(trim($r), '235')) {
        fclose($sock);
        error_log('SMTP auth failed: ' . trim($r));
        return false;
    }

    // Build message
    $boundary = '=_' . md5(uniqid('', true));
    $date     = date('r');
    $msgId    = '<' . md5(uniqid('', true)) . '@' . gethostname() . '>';
    $encFrom  = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $encSubj  = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers  = "Date: $date\r\n";
    $headers .= "Message-ID: $msgId\r\n";
    $headers .= "From: $encFrom <$fromEmail>\r\n";
    $headers .= "To: $to\r\n";
    $headers .= "Subject: $encSubj\r\n";
    $headers .= "MIME-Version: 1.0\r\n";

    if ($html) {
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $body  = "--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($text) . "\r\n";
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($html) . "\r\n";
        $body .= "--$boundary--";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n";
        $body = quoted_printable_encode($text);
    }

    $raw = $headers . "\r\n" . $body;
    // Dot-stuffing
    $raw = str_replace("\n.", "\n..", $raw);

    smtpCmd($sock, 'MAIL FROM:<' . $fromEmail . '>');
    smtpCmd($sock, 'RCPT TO:<' . $to . '>');
    smtpCmd($sock, 'DATA');
    fwrite($sock, $raw . "\r\n.\r\n");
    $r = smtpRead($sock);
    smtpCmd($sock, 'QUIT');
    fclose($sock);

    if (!str_starts_with(trim($r), '250')) {
        error_log('SMTP DATA error: ' . trim($r));
        return false;
    }
    return true;
}
