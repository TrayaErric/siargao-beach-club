<?php
// Email notifications over SMTP (e.g. Gmail with an App Password). No extra libraries needed.
// Turned off until config/config.local.php sets mail.user and mail.pass, e.g.
//   'mail' => ['user' => 'siargaobeachclub@gmail.com', 'pass' => 'abcd efgh ijkl mnop', 'notify' => 'team@example.com']
// Sending never breaks a form: failures are written to the PHP error log and the form still succeeds.
declare(strict_types=1);

function mail_config(): array
{
    static $config = null;
    if ($config === null) {
        $all = require __DIR__ . '/../config/config.php';
        $config = ($all['mail'] ?? []) + [
            'host' => 'smtp.gmail.com', 'port' => 587, 'user' => '', 'pass' => '',
            'from' => '', 'from_name' => 'Siargao Beach Club', 'notify' => '',
        ];
        $config['from'] = $config['from'] ?: $config['user'];
        $config['notify'] = $config['notify'] ?: $config['from'];
    }
    return $config;
}

function mail_enabled(): bool
{
    $c = mail_config();
    return $c['host'] !== '' && $c['user'] !== '' && $c['pass'] !== '';
}

/** Sends a plain-text email. Returns false (and logs why) instead of throwing. */
function send_mail(string|array $to, string $subject, string $body, ?string $replyTo = null): bool
{
    if (!mail_enabled()) {
        return false;
    }
    try {
        smtp_send(mail_config(), (array) $to, $subject, $body, $replyTo);
        return true;
    } catch (Throwable $e) {
        error_log('SBC mail failed (' . $subject . '): ' . $e->getMessage());
        return false;
    }
}

/** Sends to the team address(es) in mail.notify (comma-separated). */
function notify_team(string $subject, string $body, ?string $replyTo = null): bool
{
    $to = array_values(array_filter(array_map('trim', explode(',', mail_config()['notify']))));
    return $to ? send_mail($to, $subject, $body, $replyTo) : false;
}

/** Absolute link to a path on this site, e.g. site_url('admin/'). */
function site_url(string $path = ''): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/\\'); // scripts live one folder down (api/, admin/)
    return ($https ? 'https' : 'http') . '://' . $host . $base . '/' . ltrim($path, '/');
}

// ---------------------------------------------------------------- SMTP

function smtp_send(array $c, array $to, string $subject, string $body, ?string $replyTo): void
{
    $clean = fn(string $s) => trim(str_replace(["\r", "\n"], '', $s));
    $to = array_values(array_filter(array_map($clean, $to), fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
    if (!$to) throw new RuntimeException('no valid recipient');
    $from = $clean($c['from']);
    $port = (int) $c['port'];
    $implicitTls = ($c['secure'] ?? ($port === 465 ? 'ssl' : 'tls')) === 'ssl'; // 465 = SSL from the start, 587 = STARTTLS

    $remote = ($implicitTls ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $port;
    $sock = @stream_socket_client($remote, $errno, $errstr, 10);
    if (!$sock) throw new RuntimeException("connect $remote: $errstr");
    stream_set_timeout($sock, 15);

    $read = function () use ($sock): string {
        $reply = '';
        while (($line = fgets($sock, 515)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $reply;
    };
    // $label replaces the command in error messages, so login details never reach the log.
    $cmd = function (?string $line, array $ok, ?string $label = null) use ($sock, $read): string {
        if ($line !== null) fwrite($sock, $line . "\r\n");
        $reply = $read();
        if (!in_array((int) substr($reply, 0, 3), $ok, true)) {
            throw new RuntimeException(trim(($label ?? (string) $line) . ' → ' . $reply));
        }
        return $reply;
    };

    try {
        $cmd(null, [220]);
        $ehlo = 'EHLO ' . (preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['SERVER_NAME'] ?? '') ?: 'localhost');
        $cmd($ehlo, [250]);
        if (!$implicitTls) {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $cmd($ehlo, [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($c['user']), [334], 'AUTH username');
        $cmd(base64_encode(str_replace(' ', '', $c['pass'])), [235], 'AUTH password'); // Gmail shows App Passwords with spaces
        $cmd("MAIL FROM:<$from>", [250]);
        foreach ($to as $addr) $cmd("RCPT TO:<$addr>", [250, 251]);
        $cmd('DATA', [354]);

        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $enc($clean($c['from_name'])) . " <$from>",
            'To: ' . implode(', ', $to),
            'Subject: ' . $enc($clean($subject)),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo && filter_var($clean($replyTo), FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $clean($replyTo);
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        fwrite($sock, implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode(str_replace("\n", "\r\n", $body))) . ".\r\n");
        $cmd(null, [250]);
        $cmd('QUIT', [221]);
    } finally {
        fclose($sock);
    }
}
