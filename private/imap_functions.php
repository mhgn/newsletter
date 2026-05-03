<?php

# enable data type safety to prevent invalid operations
declare(strict_types=1);

function saveSentEmail(
    string $host,
    int $port,
    string $username,
    string $password,
    string $sentFolderName,
    string $mimeMessage
): void {
    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';

    $socket = @stream_socket_client(
        "ssl://{$host}:{$port}",
        $errno,
        $errstr,
        30,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if ($socket === false) {
        throw new RuntimeException("Could not connect to IMAP server: {$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 30);

    try {
        $greeting = fgets($socket);

        if ($greeting === false || !str_starts_with($greeting, '* OK')) {
            throw new RuntimeException('Invalid IMAP greeting: ' . trim((string) $greeting));
        }

        $tagCounter = 1;

        $nextTag = static function () use (&$tagCounter): string {
            return 'A' . str_pad((string) $tagCounter++, 4, '0', STR_PAD_LEFT);
        };

        # IMAP Login:
        $tag = $nextTag();
        $response = imapSendCommand(
            $socket,
            $tag,
            'LOGIN ' . imapQuote($username) . ' ' . imapQuote($password)
        );

        imapAssertOk($response, $tag, 'LOGIN failed');

        # Append message to 'Sent' folder
        $tag = $nextTag();
        $messageLength = strlen($mimeMessage);

        $appendCommand =
            $tag .
            ' APPEND ' .
            imapQuote($sentFolderName) .
            ' (\Seen) {' .
            $messageLength .
            '}';

        fwrite($socket, $appendCommand . "\r\n");
        imapWaitForContinuation($socket, $tag);
        fwrite($socket, $mimeMessage . "\r\n");
        $response = imapReadUntilTaggedResponse($socket, $tag);
        imapAssertOk($response, $tag, 'APPEND failed');

        # IMAP Logout:
        $tag = $nextTag();
        imapSendCommand($socket, $tag, 'LOGOUT');

    } finally {
        fclose($socket);
    }
}

function imapSendCommand($socket, string $tag, string $command): string
{
    fwrite($socket, $tag . ' ' . $command . "\r\n");

    return imapReadUntilTaggedResponse($socket, $tag);
}

function imapReadUntilTaggedResponse($socket, string $tag): string
{
    $response = '';

    while (!feof($socket)) {
        $line = fgets($socket);

        if ($line === false) {
            $meta = stream_get_meta_data($socket);

            if (!empty($meta['timed_out'])) {
                throw new RuntimeException('IMAP server response timed out.');
            }

            throw new RuntimeException('Could not read IMAP server response.');
        }

        $response .= $line;

        if (str_starts_with($line, $tag . ' ')) {
            return $response;
        }
    }

    throw new RuntimeException('IMAP connection closed unexpectedly.');
}

function imapWaitForContinuation($socket, string $tag): void
{
    while (!feof($socket)) {
        $line = fgets($socket);

        if ($line === false) {
            throw new RuntimeException('Could not read IMAP continuation response.');
        }

        if (str_starts_with($line, '+')) {
            return;
        }

        if (str_starts_with($line, $tag . ' ')) {
            throw new RuntimeException('IMAP server rejected APPEND command: ' . trim($line));
        }
    }

    throw new RuntimeException('IMAP connection closed before continuation response.');
}

function imapAssertOk(string $response, string $tag, string $message): void
{
    if (!preg_match('/^' . preg_quote($tag, '/') . ' OK\b/m', $response)) {
        throw new RuntimeException($message . ': ' . trim($response));
    }
}

function imapQuote(string $value): string
{
    if (str_contains($value, "\r") || str_contains($value, "\n")) {
        throw new InvalidArgumentException('IMAP quoted strings must not contain line breaks.');
    }

    return '"' . addcslashes($value, "\\\"") . '"';
}

?>

