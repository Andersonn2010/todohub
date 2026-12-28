<?php
declare(strict_types=1);

function todohub_smtp_read($socket): string {
    $response = "";
    do {
        $line = fgets($socket, 515);
        if ($line === false) throw new RuntimeException("SMTP server closed the connection.");
        $response .= $line;
    } while (strlen($line) >= 4 && $line[3] === "-");
    return $response;
}

function todohub_smtp_command($socket, string $command, array $expected): string {
    fwrite($socket, $command . "\r\n");
    $response = todohub_smtp_read($socket);
    $code = (int)substr($response, 0, 3);
    if (!in_array($code, $expected, true)) throw new RuntimeException("SMTP command failed.");
    return $response;
}

function todohub_send_reset_email(array $config, string $recipient, string $resetUrl): bool {
    $host = trim((string)($config["smtp_host"] ?? ""));
    $port = (int)($config["smtp_port"] ?? 587);
    $security = strtolower(trim((string)($config["smtp_security"] ?? "tls")));
    $username = (string)($config["smtp_user"] ?? "");
    $password = (string)($config["smtp_pass"] ?? "");
    $sender = trim((string)($config["mail_from"] ?? $username));
    if ($host === "" || $username === "" || $password === "" || !filter_var($sender, FILTER_VALIDATE_EMAIL) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) return false;

    $socket = @stream_socket_client("tcp://" . $host . ":" . $port, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) return false;
    stream_set_timeout($socket, 15);
    try {
        if ((int)substr(todohub_smtp_read($socket), 0, 3) !== 220) throw new RuntimeException("SMTP greeting failed.");
        $helo = gethostname() ?: "todohub.local";
        todohub_smtp_command($socket, "EHLO " . $helo, [250]);
        if ($security === "tls") {
            todohub_smtp_command($socket, "STARTTLS", [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException("Could not enable SMTP encryption.");
            todohub_smtp_command($socket, "EHLO " . $helo, [250]);
        } elseif ($security !== "none") {
            throw new RuntimeException("Unsupported SMTP security mode.");
        }
        todohub_smtp_command($socket, "AUTH LOGIN", [334]);
        todohub_smtp_command($socket, base64_encode($username), [334]);
        todohub_smtp_command($socket, base64_encode($password), [235]);
        todohub_smtp_command($socket, "MAIL FROM:<" . $sender . ">", [250]);
        todohub_smtp_command($socket, "RCPT TO:<" . $recipient . ">", [250, 251]);
        todohub_smtp_command($socket, "DATA", [354]);
        $subject = "Reset your TodoHub password";
        $body = "We received a request to reset your TodoHub password.\r\n\r\nOpen this link within one hour to choose a new password:\r\n" . $resetUrl . "\r\n\r\nIf you did not request this, you can ignore this email.";
        $message = "From: TodoHub <" . $sender . ">\r\n" .
            "To: <" . $recipient . ">\r\n" .
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n" .
            "MIME-Version: 1.0\r\n" .
            "Content-Type: text/plain; charset=UTF-8\r\n" .
            "Content-Transfer-Encoding: 8bit\r\n\r\n" . $body;
        $message = preg_replace("/(?m)^\./", "..", str_replace(["\r\n", "\r"], "\n", $message));
        $message = str_replace("\n", "\r\n", $message);
        fwrite($socket, $message . "\r\n.\r\n");
        if ((int)substr(todohub_smtp_read($socket), 0, 3) !== 250) throw new RuntimeException("SMTP server rejected the message.");
        todohub_smtp_command($socket, "QUIT", [221]);
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        fclose($socket);
        return false;
    }
}