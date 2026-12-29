<?php
/**
 * Minimal SMTP mailer using PHP sockets.
 * Used by rl_send_notification_email() when SMTP host is configured in site settings.
 */

function rl_smtp_send(string $toEmail, string $toName, string $subject, string $body): bool
{
    $host     = rl_setting('smtp_host', '');
    $port     = (int) rl_setting('smtp_port', '587');
    $user     = rl_setting('smtp_user', '');
    $pass     = rl_setting('smtp_pass', '');
    $from     = rl_setting('smtp_from_email', 'no-reply@ranlanka.lk');
    $fromName = rl_setting('smtp_from_name', 'Ran Lanka');

    // Fall back to PHP mail() when no SMTP host is configured
    if ($host === '') {
        return rl_php_mail_send($toEmail, $subject, $body, $from, $fromName);
    }

    $useTls  = ($port === 465);
    $useStartTls = in_array($port, [587, 2525], true);
    $proto   = $useTls ? 'ssl://' : '';

    $socket = @fsockopen($proto . $host, $port, $errno, $errstr, 10);
    if (!$socket) {
        rl_log_error("SMTP: Could not connect to {$host}:{$port} — {$errstr} ({$errno})");
        // Error suppressed for backend use
        return false;
    }

    stream_set_timeout($socket, 15);

    /**
     * @param resource $sock
     */
    $read = static function ($sock): string {
        $response = '';
        while ($line = fgets($sock, 515)) {
            $response .= $line;
            if ($line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    /**
     * @param resource $sock
     */
    $cmd = static function ($sock, string $command) use ($read): string {
        fwrite($sock, $command . "\r\n");
        return $read($sock);
    };

    $read($socket); // greeting
    $resp = $cmd($socket, 'EHLO ' . gethostname());

    if ($useStartTls) {
        $cmd($socket, 'STARTTLS');
        // Disable SSL peer verification for local/dev
        $cryptoOpts = [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ];
        stream_context_set_option($socket, ['ssl' => $cryptoOpts]);
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd($socket, 'EHLO ' . gethostname());
    }

    if ($user !== '') {
        $resp = $cmd($socket, 'AUTH LOGIN');
        if (substr($resp, 0, 3) !== '334') {
            fclose($socket);
            rl_log_error('SMTP: AUTH LOGIN not supported. Response: ' . trim($resp));
            return false;
        }
        $cmd($socket, base64_encode($user));
        $resp = $cmd($socket, base64_encode($pass));
        if (substr($resp, 0, 3) !== '235') {
            fclose($socket);
            rl_log_error('SMTP: Auth failed. Response: ' . trim($resp));
            return false;
        }
    }

    $cmd($socket, 'MAIL FROM:<' . $from . '>');
    $cmd($socket, 'RCPT TO:<' . $toEmail . '>');
    $cmd($socket, 'DATA');

    $date    = date('r');
    $msgId   = '<' . bin2hex(random_bytes(8)) . '@ranlanka.lk>';
    $headers = "Date: {$date}\r\n"
        . "Message-ID: {$msgId}\r\n"
        . "From: {$fromName} <{$from}>\r\n"
        . "To: {$toName} <{$toEmail}>\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n"
        . "\r\n";

    $bodyDotSafe = str_replace("\n.", "\n..", $body);
    $resp = $cmd($socket, $headers . $bodyDotSafe . "\r\n.");

    $cmd($socket, 'QUIT');
    fclose($socket);

    if (substr($resp, 0, 3) !== '250') {
        rl_log_error('SMTP: Message rejected. Response: ' . trim($resp));
        return false;
    }

    return true;
}

function rl_php_mail_send(string $toEmail, string $subject, string $body, string $fromEmail, string $fromName): bool
{
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-type: text/plain; charset=UTF-8',
        'From: ' . $fromName . ' <' . $fromEmail . '>',
    ]);
    return (bool) @mail($toEmail, $subject, $body, $headers);
}

function rl_smtp_send_with_attachment(
    string $toEmail,
    string $toName,
    string $subject,
    string $body,
    string $attachmentFileName,
    string $attachmentBinary,
    string $attachmentMime = 'application/pdf'
): bool {
    $host     = rl_setting('smtp_host', '');
    $port     = (int) rl_setting('smtp_port', '587');
    $user     = rl_setting('smtp_user', '');
    $pass     = rl_setting('smtp_pass', '');
    $from     = rl_setting('smtp_from_email', 'no-reply@ranlanka.lk');
    $fromName = rl_setting('smtp_from_name', 'Ran Lanka');

    if ($host === '') {
        return rl_php_mail_send_with_attachment($toEmail, $subject, $body, $from, $fromName, $attachmentFileName, $attachmentBinary, $attachmentMime);
    }

    $useTls = ($port === 465);
    $useStartTls = in_array($port, [587, 2525], true);
    $proto = $useTls ? 'ssl://' : '';

    $socket = @fsockopen($proto . $host, $port, $errno, $errstr, 10);
    if (!$socket) {
        rl_log_error("SMTP: Could not connect to {$host}:{$port} — {$errstr} ({$errno})");
        return false;
    }

    stream_set_timeout($socket, 15);

    $read = static function ($sock): string {
        $response = '';
        while ($line = fgets($sock, 515)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    $cmd = static function ($sock, string $command) use ($read): string {
        fwrite($sock, $command . "\r\n");
        return $read($sock);
    };

    $read($socket);
    $cmd($socket, 'EHLO ' . gethostname());

    if ($useStartTls) {
        $cmd($socket, 'STARTTLS');
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd($socket, 'EHLO ' . gethostname());
    }

    if ($user !== '') {
        $resp = $cmd($socket, 'AUTH LOGIN');
        if (substr($resp, 0, 3) !== '334') {
            fclose($socket);
            rl_log_error('SMTP: AUTH LOGIN not supported. Response: ' . trim($resp));
            return false;
        }
        $cmd($socket, base64_encode($user));
        $resp = $cmd($socket, base64_encode($pass));
        if (substr($resp, 0, 3) !== '235') {
            fclose($socket);
            rl_log_error('SMTP: Auth failed. Response: ' . trim($resp));
            return false;
        }
    }

    $cmd($socket, 'MAIL FROM:<' . $from . '>');
    $cmd($socket, 'RCPT TO:<' . $toEmail . '>');
    $cmd($socket, 'DATA');

    $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $attachmentFileName) ?: 'invoice.pdf';
    $boundary = 'boundary_' . bin2hex(random_bytes(8));
    $date = date('r');
    $msgId = '<' . bin2hex(random_bytes(8)) . '@ranlanka.lk>';

    $headers = "Date: {$date}\r\n"
        . "Message-ID: {$msgId}\r\n"
        . "From: {$fromName} <{$from}>\r\n"
        . "To: {$toName} <{$toEmail}>\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n"
        . "\r\n";

    $multipartBody = '';
    $multipartBody .= "--{$boundary}\r\n";
    $multipartBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $multipartBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $multipartBody .= $body . "\r\n\r\n";

    $multipartBody .= "--{$boundary}\r\n";
    $multipartBody .= "Content-Type: {$attachmentMime}; name=\"{$safeFileName}\"\r\n";
    $multipartBody .= "Content-Transfer-Encoding: base64\r\n";
    $multipartBody .= "Content-Disposition: attachment; filename=\"{$safeFileName}\"\r\n\r\n";
    $multipartBody .= chunk_split(base64_encode($attachmentBinary));
    $multipartBody .= "\r\n--{$boundary}--\r\n";

    $payload = $headers . str_replace("\n.", "\n..", $multipartBody);
    $resp = $cmd($socket, $payload . "\r\n.");

    $cmd($socket, 'QUIT');
    fclose($socket);

    if (substr($resp, 0, 3) !== '250') {
        rl_log_error('SMTP attachment: Message rejected. Response: ' . trim($resp));
        return false;
    }

    return true;
}

function rl_php_mail_send_with_attachment(
    string $toEmail,
    string $subject,
    string $body,
    string $fromEmail,
    string $fromName,
    string $attachmentFileName,
    string $attachmentBinary,
    string $attachmentMime = 'application/pdf'
): bool {
    $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $attachmentFileName) ?: 'invoice.pdf';
    $boundary = 'boundary_' . bin2hex(random_bytes(8));

    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'From: ' . $fromName . ' <' . $fromEmail . '>',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
    ]);

    $message = '';
    $message .= '--' . $boundary . "\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $body . "\r\n\r\n";

    $message .= '--' . $boundary . "\r\n";
    $message .= 'Content-Type: ' . $attachmentMime . '; name="' . $safeFileName . "\"\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n";
    $message .= 'Content-Disposition: attachment; filename="' . $safeFileName . "\"\r\n\r\n";
    $message .= chunk_split(base64_encode($attachmentBinary));
    $message .= "\r\n--" . $boundary . "--\r\n";

    return (bool) @mail($toEmail, $subject, $message, $headers);
}
