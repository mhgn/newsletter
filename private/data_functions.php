<?php

# enable data type safety to prevent invalid operations
declare(strict_types=1);

function createDatabaseConnection(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    return new PDO(
        $dsn,
        DB_USER,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}

function subscriptionsTableExists(PDO $pdo): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = :database_name
          AND TABLE_NAME = :table_name
    ");

    $stmt->execute([
        ':database_name' => DB_NAME,
        ':table_name'    => SUBSCRIPTIONS_TABLE,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function createSubscriptionsTableIfMissing(PDO $pdo): bool
{
    if (subscriptionsTableExists($pdo)) {
        return false;
    } else {

    $sql = sprintf("
            CREATE TABLE '%s' (
                id CHAR(32) NOT NULL,
                email VARCHAR(255) NOT NULL,
                opt_in_hash CHAR(64) DEFAULT NULL,
                opted_in_at DATETIME NOT NULL,
                opted_in_from_ip VARCHAR(45) DEFAULT NULL,
                opt_in_expires_at DATETIME DEFAULT NULL,
                confirmed_at DATETIME DEFAULT NULL,
                confirmed_from_ip VARCHAR(45) DEFAULT NULL,
                unsubscribed_at DATETIME DEFAULT NULL,
                unsubscribed_from_ip VARCHAR(45) DEFAULT NULL,
                unsubscribed_reason TINYINT UNSIGNED NOT NULL DEFAULT 0,
                unsubscribed_other VARCHAR(255) DEFAULT NULL,

                PRIMARY KEY (id),
                UNIQUE KEY unique_subscribtions_email (email),
                INDEX idx_subscribtions_opt_in_hash (opt_in_hash)
            )
            ENGINE = InnoDB
            DEFAULT CHARACTER SET utf8mb4
            COLLATE utf8mb4_unicode_ci
        ", SUBSCRIPTIONS_TABLE);

        $pdo->exec($sql);

        return true;
    }
}

function hasActiveSubscription(PDO $pdo, string $toEmail): bool
{
    $sql = sprintf("
        SELECT 1
        FROM `%s`
        WHERE email = :email
            AND confirmed_at IS NOT NULL
            AND unsubscribed_at IS NULL
        LIMIT 1
    ", SUBSCRIPTIONS_TABLE);

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':email' => $toEmail,
    ]);

    return (bool) $stmt->fetchColumn();
}

function getClientIP(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    if ($ip === null || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return null;
    }

    return $ip;
}

function createOrUpdateSubscriberRecord(
    PDO $pdo,
    string $toEmail,
    string $tokenHash,
    string $optInExpiresAt
): bool {

    $idExistsSql = sprintf("
        SELECT 1
        FROM `%s`
        WHERE id = :id
        LIMIT 1
    ", SUBSCRIPTIONS_TABLE);

    $idExistsStmt = $pdo->prepare($idExistsSql);

    do {
        $id = bin2hex(random_bytes(16));   # CHAR(32)

        $idExistsStmt->execute([
            ':id' => $id,
        ]);

        $idAlreadyExists = (bool) $idExistsStmt->fetchColumn();
    } while ($idAlreadyExists);

    $clientIP = getClientIP();

    $sql = sprintf("
        INSERT INTO `%s` (
            id,
            email,
            opt_in_hash,
            opted_in_at,
            opted_in_from_ip,
            opt_in_expires_at,
            confirmed_at,
            confirmed_from_ip,
            unsubscribed_at,
            unsubscribed_from_ip,
            unsubscribed_reason,
            unsubscribed_other
        ) VALUES (
            :id,
            :email,
            :opt_in_hash,
            NOW(),
            :opted_in_from_ip,
            :opt_in_expires_at,
            NULL,
            NULL,
            NULL,
            NULL,
            0,
            NULL
        )
        ON DUPLICATE KEY UPDATE
            id = VALUES(id),
            opt_in_hash = VALUES(opt_in_hash),
            opted_in_at = NOW(),
            opted_in_from_ip = VALUES(opted_in_from_ip),
            opt_in_expires_at = VALUES(opt_in_expires_at),
            confirmed_at = NULL,
            confirmed_from_ip = NULL,
            unsubscribed_at = NULL,
            unsubscribed_from_ip = NULL,
            unsubscribed_reason = 0,
            unsubscribed_other = NULL
    ", SUBSCRIPTIONS_TABLE);

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':id' => $id,
        ':email' => $toEmail,
        ':opt_in_hash' => strtolower($tokenHash),
        ':opted_in_from_ip' => $clientIP,
        ':opt_in_expires_at' => $optInExpiresAt,
    ]);
}

function isValidHex32(mixed $value): bool
{
    return is_string($value) && preg_match('/^[a-f0-9]{32}$/i', $value) === 1;
}

function confirmSubscription(PDO $pdo, string $tokenHash): bool
{
    if ($tokenHash === '') {
        return false;
    }

    $clientIP = getClientIP();

    $sql = sprintf("
        UPDATE `%s`
        SET
            confirmed_at = NOW(),
            confirmed_from_ip = :confirmed_from_ip,
            opt_in_hash = NULL,
            opt_in_expires_at = NULL
        WHERE opt_in_hash = :opt_in_hash
          AND confirmed_at IS NULL
          AND unsubscribed_at IS NULL
          AND (
              opt_in_expires_at IS NULL
              OR opt_in_expires_at >= NOW()
          )
        LIMIT 1
    ", SUBSCRIPTIONS_TABLE);

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':confirmed_from_ip' => $clientIP,
        ':opt_in_hash' => $tokenHash,
    ]);

    return $stmt->rowCount() === 1;
}

?>

