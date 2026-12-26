<?php
/**
 * Lightweight Pure-PHP SMTP (STARTTLS Port 587) + Telegram Notification Helper
 * Designed specifically for InfinityFree (where PHP mail() & Port 25 are blocked).
 */
class Notifier {
    public static function sendSmtpEmail(
        string $host,
        int $port,
        string $username,
        string $password,
        string $toEmail,
        string $replyTo,
        string $subject,
        string $htmlBody
    ): array {
        if ($host === '' || $username === '' || $password === '' || $toEmail === '') {
            return ['ok' => false, 'message' => 'SMTP credentials not configured'];
        }

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 12);
        if (!$fp) {
            return ['ok' => false, 'message' => "SMTP connect failed: {$errstr} ({$errno})"];
        }
        stream_set_timeout($fp, 12);

        $read = function() use ($fp): string {
            $resp = '';
            while (($line = fgets($fp, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $resp;
        };
        $cmd = function(string $command) use ($fp, $read): string {
            fwrite($fp, $command . "\r\n");
            return $read();
        };

        $banner = $read();
        if (strpos($banner, '220') !== 0) {
            fclose($fp);
            return ['ok' => false, 'message' => 'Unexpected SMTP banner: ' . trim($banner)];
        }

        $ehlo = $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if ($port === 587 && stripos($ehlo, 'STARTTLS') !== false) {
            $tlsResp = $cmd('STARTTLS');
            if (strpos($tlsResp, '220') !== 0) {
                fclose($fp);
                return ['ok' => false, 'message' => 'STARTTLS failed: ' . trim($tlsResp)];
            }
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return ['ok' => false, 'message' => 'TLS encryption handshake failed'];
            }
            $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        }

        $authResp = $cmd('AUTH LOGIN');
        if (strpos($authResp, '334') !== 0) {
            fclose($fp);
            return ['ok' => false, 'message' => 'AUTH LOGIN rejected: ' . trim($authResp)];
        }
        $cmd(base64_encode($username));
        $passResp = $cmd(base64_encode($password));
        if (strpos($passResp, '235') !== 0) {
            fclose($fp);
            return ['ok' => false, 'message' => 'SMTP authentication failed (check Gmail App Password)'];
        }

        $cmd("MAIL FROM:<{$username}>");
        $rcpt = $cmd("RCPT TO:<{$toEmail}>");
        if (strpos($rcpt, '250') !== 0 && strpos($rcpt, '251') !== 0) {
            fclose($fp);
            return ['ok' => false, 'message' => 'Recipient rejected: ' . trim($rcpt)];
        }

        $cmd('DATA');
        $safeSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            "From: Portfolio Alert <{$username}>",
            "To: <{$toEmail}>",
            "Reply-To: {$replyTo}",
            "Subject: {$safeSubject}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Date: " . date('r')
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", $htmlBody) . "\r\n.";
        $dataResp = $cmd($payload);
        $cmd('QUIT');
        fclose($fp);

        if (strpos($dataResp, '250') === 0) {
            return ['ok' => true, 'message' => 'Email sent'];
        }
        return ['ok' => false, 'message' => 'SMTP DATA error: ' . trim($dataResp)];
    }

    public static function sendTelegram(string $botToken, string $chatId, string $text): array {
        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'message' => 'Telegram not configured'];
        }
        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $postFields = http_build_query([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ]);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['ok' => ($code === 200), 'message' => $code === 200 ? 'Telegram sent' : "Telegram HTTP {$code}"];
        }
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $postFields,
            'timeout' => 8
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        return ['ok' => ($res !== false), 'message' => $res !== false ? 'Telegram sent' : 'Telegram failed'];
    }

    public static function sendNtfy(
        string $server,
        string $topic,
        string $title,
        string $message,
        string $priority = 'high',
        string $tags = 'briefcase',
        string $token = ''
    ): array {
        $server = rtrim(trim($server ?: 'https://ntfy.sh'), '/');
        $topic = ltrim(trim($topic), '/');
        if ($topic === '') {
            return ['ok' => false, 'message' => 'ntfy topic not configured'];
        }
        $url = $server . '/' . rawurlencode($topic);
        $cleanTitle = preg_replace('/[\r\n]+/', ' ', $title);
        $headers = [
            'Title: ' . $cleanTitle,
            'Priority: ' . $priority,
            'Tags: ' . $tags,
            'Content-Type: text/plain; charset=utf-8'
        ];
        if (trim($token) !== '') {
            $headers[] = 'Authorization: Bearer ' . trim($token);
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $message,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
            ]);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'message' => 'ntfy sent'];
            }
            return ['ok' => false, 'message' => $err ? "ntfy cURL: {$err}" : "ntfy HTTP {$code}"];
        }

        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $message,
            'timeout' => 8
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        return ['ok' => ($res !== false), 'message' => $res !== false ? 'ntfy sent' : 'ntfy failed'];
    }
}
