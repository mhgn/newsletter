<?php

# Enable data type safety to prevent invalid operations
declare(strict_types=1);

# Load configuration
require_once __DIR__ . '/../../private/constants.php';

# Load custom data handling functions
require_once __DIR__ . '/../../private/data_functions.php';

$userMessage = '';

$in = $_GET['in'] ?? null;
$out = $_POST['out'] ?? ($_GET['out'] ?? null);

$in = is_string($in) ? trim($in) : null;
$out = is_string($out) ? trim($out) : null;

if ($in !== null) {
    if (isValidHex32($in)) {

        try {
            $pdo = createDatabaseConnection();
            $tokenHash = hash_hmac('sha256', $in, OPT_IN_SECRET);
            $confirmed = confirmSubscription($pdo, $tokenHash);

            if ($confirmed) {
                $userMessage = SUBSCRIPTION_CONFIRMED;
            } else {
                $userMessage = ERROR_TOKEN_INVALID;
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo 'Database error: ' .
                htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        } finally {
            $pdo = null;
        }
    }
} else {
    $userMessage = 'Diese Seite ist (noch) leer.';
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(EMAIL_FROM, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>

    <!-- Favicon -->
    <link rel="icon" href="/newsletter/logo-aktionsbuendnis-psychotherapie.png" />

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        form {
            max-width: 400px;
        }

        h1 {
            font-size: 18px;
        }

        input, button {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            font-size: 16px;
        }

        button {
            cursor: pointer;
        }

        .message {
            margin-top: 20px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<?php if ($userMessage !== ''): ?>
    <p class="message">
        <?= htmlspecialchars($userMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </p>
<?php endif; ?>

</body>
</html>

