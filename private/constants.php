<?php

# enable data type safety to prevent invalid operations
declare(strict_types=1);

# basic setup
const EMAIL_USERNAME = 'newsletter@mydomain.com';
const EMAIL_PASSWORD = 'secret-passphrase-for-mailbox-access-change-this';
const EMAIL_FROM = 'Newsletter';
const EMAIL_SUBJECT = 'Newsletter-Anmeldung';
const OPT_IN_URL = 'https://mydomain.com/newsletter/opt.php?in=';
const OPT_OUT_URL = 'https://mydomain.com/newsletter/opt.php?out=';
const OPT_IN_SECRET = 'put-a-long-random-secret-here-change-this';
const OPT_IN_TOKEN_LIFETIME_SECONDS = 86400;   # 24 hours

# SMTP setup for sending emails
const SMTP_HOST = 'smtp.mydomain.com';
const SMTP_PORT = 465;

# IMAP setup for receiving emails
const IMAP_HOST = 'imap.mydomain.com';
const IMAP_PORT = 993;
const IMAP_SENT_FOLDER_NAME = 'Sent';   # this may be different for your email provider

# database setup
const DB_HOST = 'dbhost.mydomain.com';
const DB_PORT = 3306;
const DB_CHARSET = 'utf8mb4';
const DB_NAME = 'change-this-name';
const DB_USER = 'change-this-user';
const DB_PASSWORD = 'secret-passphrase-for-database-access-change-this';
const SUBSCRIPTIONS_TABLE = 'subscriptions';

# contents of the validation email
const VALIDATION_HTML = '­Willkommen!<p>
&nbsp;<br>
Vielen Dank für die Anmeldung zum Newsletter.<p>
Bitte bestätige deine Registrierung, indem du <a href="%s">diesen Link</a> besuchst, der 24 Stunden gültig ist.<p>
Solltest du dich nicht mit dieser E-Mail-Adresse registriert haben oder willst du den Newsletter doch nicht erhalten, bestätige diese Registrierung nicht.<p>
Mit freundlichen Grüßen<br>
Name<p>
&nbsp;<br>
­<i>Impressum:</i><br>
Change this.';

const VALIDATION_TEXT = 'Willkommen!\n
Vielen Dank für die Anmeldung zum Newsletter.\n
Bitte bestätige deine Registrierung, indem du diesen Link besuchst:\n
%s\n
Dieser Link zur Registrierung ist 24 Stunden gültig.\n
Solltest du dich nicht mit dieser E-Mail-Adresse registriert haben oder willst du den Newsletter doch nicht erhalten, bestätige diese Registrierung nicht.\n
Mit freundlichen Grüßen\n
Name\n
­\n
Impressum:\n\nChange this.';

# messages to the user
const EMAIL_SENT = 'Eine E-Mail mit einem Bestätigungslink wurde an %s geschickt. Bis sie ankommt, kann es eine Minute dauern. In dem Fall, dass diese Adresse schon für unseren Newsletter angemeldet ist, wurde keine E-Mail versendet.';
const SUBSCRIPTION_CONFIRMED = 'Deine Newsletter-Anmeldung wurde erfolgreich bestätigt. Jeder an dich versandte Newsletter wird einen personalisierten Link zur Abmeldung enthalten. Bis dahin antworte bitte auf die Bestätigungs-Mail, wenn du dein Abonnement kündigen möchtest. Dieser E-Mail-Verteiler befindet sich noch in der Aufbauphase.';
const ERROR_INVALID_EMAIL = 'Bitte gib eine gültige E-Mail-Adresse ein.';
const ERROR_PRIVACY_NOT_CHECKED = 'Setze bitte das Häkchen für die Datenschutzbestimmungen, wenn du unseren Newsletter erhalten möchtest.';
const ERROR_TOKEN_INVALID = 'Der Bestätigungslink ist ungültig, bereits verwendet oder abgelaufen.';

# reasons to unsubscribe
const UNSUB_REASON_NONE = 0;
const UNSUB_REASON_NO_INTEREST = 1;
const UNSUB_REASON_TOO_OFTEN = 2;
const UNSUB_REASON_NOT_RELEVANT = 3;
const UNSUB_REASON_SPAM = 4;
const UNSUB_REASON_MAILBOX_FULL = 5;
const UNSUB_REASON_OTHER = 99;

?>

