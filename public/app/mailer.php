<?php
/**
 * Відправка листа: SMTP (якщо налаштовано) або PHP mail().
 * Мінімальний SMTP-клієнт без залежностей: SSL (465) або STARTTLS (587), AUTH LOGIN.
 */
declare(strict_types=1);

function send_mail(string $to, string $subject, string $html, string $replyTo = ''): bool
{
    $cfg  = config()['mail'];
    $host = preg_replace('/^www\./', '', parse_url(base_url(), PHP_URL_HOST) ?: 'localhost');
    $from = $cfg['from'] ?: ('noreply@' . $host);
    $name = '=?UTF-8?B?' . base64_encode($cfg['from_name'] ?: 'Сайт') . '?=';
    $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers = [
        'From: ' . $name . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $host . '>',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $body = chunk_split(base64_encode($html));

    if (!empty($cfg['smtp']['host'])) {
        return smtp_send($cfg['smtp'], $from, $to, $subj, $headers, $body);
    }
    return @mail($to, $subj, $body, implode("\r\n", $headers), '-f' . $from);
}

function smtp_send(array $s, string $from, string $to, string $subj, array $headers, string $body): bool
{
    $secure = strtolower((string)($s['secure'] ?? 'ssl'));
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $s['host'] . ':' . (int)($s['port'] ?? 465);
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log("SMTP connect failed: $errstr");
        return false;
    }
    stream_set_timeout($fp, 15);
    $read = static function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = static function (string $c, array $ok) use ($fp, $read): bool {
        fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            error_log('SMTP: ' . trim($r));
            return false;
        }
        return true;
    };
    $ehlo = 'EHLO ' . (gethostname() ?: 'localhost');
    $ok = in_array((int)substr($read(), 0, 3), [220], true) && $cmd($ehlo, [250]);
    if ($ok && $secure === 'tls') {
        $ok = $cmd('STARTTLS', [220])
            && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
            && $cmd($ehlo, [250]);
    }
    $ok = $ok && $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode((string)$s['user']), [334]) && $cmd(base64_encode((string)$s['pass']), [235])
        && $cmd('MAIL FROM:<' . $from . '>', [250]) && $cmd('RCPT TO:<' . $to . '>', [250, 251]) && $cmd('DATA', [354]);
    if ($ok) {
        $msg = 'To: <' . $to . ">\r\nSubject: " . $subj . "\r\n" . implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $msg = preg_replace('/^\./m', '..', $msg);
        $ok = $cmd($msg . "\r\n.", [250]);
    }
    @fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return $ok;
}
