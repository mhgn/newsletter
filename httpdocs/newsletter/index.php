<?php

# Enable data type safety to prevent invalid operations
declare(strict_types=1);

# The following two lines reference PHP namespaces, not directories
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

# Top-level includes are clearer and easier to debug than conditional includes.
# Hence they go here, although their functionality is needed only further down.

# BEFORE FIRST USE, please copy the following three files
# from https://github.com/PHPMailer/PHPMailer/tree/master/src
# Then this will load PHPMailer each time this script is executed
require_once __DIR__ . '/../../private/Exception.php';
require_once __DIR__ . '/../../private/PHPMailer.php';
require_once __DIR__ . '/../../private/SMTP.php';

# Load configuration
require_once __DIR__ . '/../../private/constants.php';

# Load custom data handling functions
require_once __DIR__ . '/../../private/data_functions.php';

# Load custom IMAP functions
require_once __DIR__ . '/../../private/imap_functions.php';

# If no email address was posted, then show no message to the user
$userMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $privacyAccepted = isset($_POST['privacy']) && $_POST['privacy'] === '1';

    # Remove any leading or trailing whitespace from user email
    $toEmail = trim($_POST['email'] ?? '');

    # Remove all illegal characters from user email
    $toEmail = filter_var($toEmail, FILTER_SANITIZE_EMAIL);

    if (!$privacyAccepted ) {   # GDPR requirements not accepted
        $userMessage = ERROR_PRIVACY_NOT_CHECKED;   
    } elseif (filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {   # Use PHP’s built-in email validation filter

        try {
            $pdo = createDatabaseConnection();
            # $created = createSubscriptionsTableIfMissing($pdo);

            # this is an active subscription, but for privacy pretend we're sending the registration email 
            if (hasActiveSubscription($pdo, $toEmail)) {
                $userMessage = sprintf(EMAIL_SENT, $toEmail);   
            } else {

                # create opt in token 
                $token = bin2hex(random_bytes(16));
                $tokenHash = hash_hmac('sha256', $token, OPT_IN_SECRET);
                $expiresAt = date('Y-m-d H:i:s', time() + OPT_IN_TOKEN_LIFETIME_SECONDS);
                createOrUpdateSubscriberRecord($pdo, $toEmail, $tokenHash, $expiresAt);

                try {
                    # true means: PHPMailer will throw external exceptions for better error handling
                    $mail = new PHPMailer(true);

                    # SMTP setup
                    $mail->isSMTP();
                    $mail->Host       = SMTP_HOST;
                    $mail->Port       = SMTP_PORT;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = EMAIL_USERNAME;
                    $mail->Password   = EMAIL_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;

                    # email header setup
                    $mail->CharSet = 'UTF-8';
                    $mail->setFrom(EMAIL_USERNAME, EMAIL_FROM);
                    $mail->addAddress($toEmail);
                    $mail->Subject = EMAIL_SUBJECT;

                    # provide validation email body as HTML and as plain text
                    $mail->isHTML(true);
                    $confirmationUrl = OPT_IN_URL . urlencode($token);
                    $mail->Body = sprintf(VALIDATION_HTML, $confirmationUrl);
                    $mail->AltBody = sprintf(VALIDATION_TEXT, $confirmationUrl);

                    # send email via SMTP
                    $mail->send();

                    # get the email that has just been sent
                    $mimeMessage = $mail->getSentMIMEMessage();

                    # save the email in 'Sent' folder via IMAP
                    saveSentEmail(
                        host: IMAP_HOST,
                        port: IMAP_PORT,
                        username: EMAIL_USERNAME,
                        password: EMAIL_PASSWORD,
                        sentFolderName: IMAP_SENT_FOLDER_NAME,
                        mimeMessage: $mimeMessage
                    );

                    $userMessage = sprintf(EMAIL_SENT, $toEmail);

                } catch (PHPMailerException $e) {
                    $userMessage =  'PHPMailer-Fehler: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                } catch (Throwable $e) {
                    $userMessage =  'Allgemeiner Fehler: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                }
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo 'Database error: ' .
                htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        } finally {
            $pdo = null;
        }
    } else {
        $userMessage = ERROR_INVALID_EMAIL;
    }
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

<h1>Abonniere den Newsletter des Aktionsb&uuml;ndnisses Psychotherapie Sachsen!</h1>

Wir informieren dich &uuml;ber folgende Themen:<p>

<ul>
    <li>Termine f&uuml;r Kundgebungen und Infost&auml;nde</li>
    <li>Termine f&uuml;r regionale Treffen per Video und vor Ort</li>
    <li>Bitten um Unterst&uuml;tzung beim Mitzeichnen von Petitionen</li>
    <li>Bitten um Unterst&uuml;tzung bei Gespr&auml;chen mit Politiker*innen</li>
    <li>Links zu Infomaterial f&uuml;r dich und deine Patient*innen</li>
    <li>Weitere ausgew&auml;hlte Nachrichten aus unseren bundesweiten Discord-Kan&auml;len</li>
    <li>Informationen zur Gr&uuml;ndung des Aktionsb&uuml;ndnisses Psychotherapie als e. V.</li>
</ul>

Jeden Mittwoch erh&auml;ltst du einen kostenlosen Newsletter. Du kannst ihn jederzeit k&uuml;ndigen.<p>

Das hier ist eine funktionierende Testversion, ein Minimum Viable Product. Wir arbeiten daran weiter und sind dankbar f&uuml;r R&uuml;ckmeldungen, z. B. an die Absender-E-Mail dieses Newsletters.<p>

Wenn du das folgende Formular ausf&uuml;llst und absendest, best&auml;tigst du damit, dass die von dir angegebenen Informationen bei der <a href="https://www.netcup.com/de/kontakt/datenschutzerklaerung" target="_blank">netcup GmbH</a> am Serverstandort N&uuml;rnberg gespeichert werden d&uuml;rfen.<p>
&nbsp;<p>

<form method="post" action="">
    <label for="email">deine E-Mail-Adresse:</label>
    <input
        type="email"
        id="email"
        name="email"
        required
        placeholder="name@seite.de"
    >

    <div style="display: flex; align-items: center; gap: 30px; padding: 30px;">
        <input
            type="checkbox"
            id="privacy"
            name="privacy"
            value="1"
            required
        >
        <label for="privacy">
            Ich habe die <a href="https://xn--matthias-glckner-wwb.de/dsgvo.html" target="_blank">Datenschutzbestimmungen (das ist ein Platzhalter, es geht noch genauer)</a> gelesen und erkenne diese ausdr&uuml;cklich an.
        </label>
    </div>

    <button type="submit">Newsletter abonnieren</button>
</form>

<?php if ($userMessage !== ''): ?>
    <p class="message">
        <?= htmlspecialchars($userMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </p>
<?php endif; ?>

</body>
</html>

