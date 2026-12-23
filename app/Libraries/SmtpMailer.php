<?php
namespace App\Libraries;

/**
 * Pure-PHP SMTP Mailer supporting Gmail SMTP (TLS 587 / SSL 465) and file attachments
 */
class SmtpMailer
{
    public static function isConfigured(): bool
    {
        return get_setting('smtp_enabled', '0') === '1'
            && get_setting('smtp_username', '') !== ''
            && get_setting('smtp_app_password', '') !== '';
    }

    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody, array $attachments = []): array
    {
        $host = trim(get_setting('smtp_host', 'smtp.gmail.com'));
        $port = (int) get_setting('smtp_port', '587');
        $enc = strtolower(trim(get_setting('smtp_encryption', 'tls')));
        $user = trim(get_setting('smtp_username', ''));
        $pass = trim(get_setting('smtp_app_password', ''));
        $fromEmail = trim(get_setting('smtp_from_email', '')) ?: $user;
        $fromName = trim(get_setting('smtp_from_name', get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound')));

        if ($host === '' || $user === '' || $pass === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'SMTP settings are incomplete or recipient email is invalid.'];
        }

        $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$socket) {
            return ['ok' => false, 'error' => "Could not connect to SMTP server ($host:$port): $errstr"];
        }

        stream_set_timeout($socket, 15);

        try {
            self::expect($socket, 220);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            self::cmd($socket, "EHLO $ehloHost", 250);

            if ($enc === 'tls') {
                self::cmd($socket, "STARTTLS", 220);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new \RuntimeException('Failed to enable TLS encryption.');
                }
                self::cmd($socket, "EHLO $ehloHost", 250);
            }

            self::cmd($socket, "AUTH LOGIN", 334);
            self::cmd($socket, base64_encode($user), 334);
            self::cmd($socket, base64_encode($pass), 235);

            self::cmd($socket, "MAIL FROM:<$fromEmail>", 250);
            self::cmd($socket, "RCPT TO:<$toEmail>", 250);
            self::cmd($socket, "DATA", 354);

            $boundary = '==PRX_MIXED_' . bin2hex(random_bytes(8));
            $headers = [];
            $headers[] = 'Date: ' . date('r');
            $headers[] = 'From: ' . self::encodeHeader($fromName) . " <$fromEmail>";
            $headers[] = 'To: ' . self::encodeHeader($toName ?: $toEmail) . " <$toEmail>";
            $headers[] = 'Subject: ' . self::encodeHeader($subject);
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';

            $message = implode("\r\n", $headers) . "\r\n\r\n";
            $message .= "--$boundary\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($htmlBody)) . "\r\n";

            foreach ($attachments as $att) {
                $path = $att['path'] ?? '';
                if ($path !== '' && is_file($path) && is_readable($path)) {
                    $filename = $att['name'] ?? basename($path);
                    $mime = $att['mime'] ?? 'application/pdf';
                    $data = file_get_contents($path);
                    $message .= "--$boundary\r\n";
                    $message .= "Content-Type: $mime; name=\"" . addslashes($filename) . "\"\r\n";
                    $message .= "Content-Transfer-Encoding: base64\r\n";
                    $message .= "Content-Disposition: attachment; filename=\"" . addslashes($filename) . "\"\r\n\r\n";
                    $message .= chunk_split(base64_encode($data)) . "\r\n";
                }
            }

            $message .= "--$boundary--\r\n.";
            fwrite($socket, $message . "\r\n");
            self::expect($socket, 250);
            self::cmd($socket, "QUIT", 221);
            fclose($socket);

            return ['ok' => true];
        } catch (\Throwable $e) {
            @fclose($socket);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private static function cmd($socket, string $cmd, int $expectedCode): void
    {
        fwrite($socket, $cmd . "\r\n");
        self::expect($socket, $expectedCode);
    }

    private static function expect($socket, int $expectedCode): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new \RuntimeException("SMTP Error (expected $expectedCode, got $code): " . trim($response));
        }
        return $response;
    }

    private static function encodeHeader(string $text): string
    {
        if (preg_match('/[^\x20-\x7E]/', $text)) {
            return '=?UTF-8?B?' . base64_encode($text) . '?=';
        }
        return $text;
    }
}
