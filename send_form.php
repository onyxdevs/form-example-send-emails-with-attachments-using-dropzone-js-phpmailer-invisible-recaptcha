<?php
/**
 * Sends the project planner form with its attachments, using PHPMailer, after
 * Google has confirmed the invisible reCAPTCHA
 *
 * The browser never decides who gets the e-mail or which file goes with it:
 * the receiver is set here, and only files that came through file-upload.php are
 * attached.
 */

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/phpMailer/src/Exception.php';
require __DIR__ . '/phpMailer/src/PHPMailer.php';
require __DIR__ . '/phpMailer/src/SMTP.php';

// Your e-mail account, you can get these settings from your mail provider
const SMTP_HOST     = 'SMTP_HOST';
const SMTP_PORT     = 587;
const SMTP_USERNAME = 'YOUR_EMAIL';    // The e-mails are sent from this address
const SMTP_PASSWORD = 'YOUR_PASSWORD';
const FROM_NAME     = 'YOUR_NAME';
const TARGET_EMAIL  = 'TARGET_EMAIL';  // Who receives the form

// The secret key of your reCAPTCHA, its site key goes in scripts.js
const RECAPTCHA_SECRET = 'YOUR_SECRET_KEY';

// The same as in file-upload.php
const UPLOAD_DIR = __DIR__ . '/uploads/';
const NAME       = '~^[0-9a-f]{32}-[^./]*[.][a-z]+$~D';

// The fields of the form, in the order they have in the e-mail
const FIELDS = [
    'planner_name'                => 'Name',
    'planner_company'             => 'Brand name',
    'planner_email'               => 'E-mail',
    'planner_phone'               => 'Telephone',
    'planner_project_type'        => 'Project type',
    'planner_project_description' => 'Project description',
    'planner_ideal_timeframe'     => 'Project date',
    'planner_referral'            => 'Referrer',
];
const REQUIRED = ['planner_name', 'planner_email', 'planner_phone', 'planner_project_type'];

function reply($status, $data)
{
    http_response_code($status);
    header('Content-Type: application/json');

    exit(json_encode($data));
}

// Only the texts we expect, anything else counts as empty
$form = array_map(fn ($value) => is_string($value) ? trim($value) : '', $_POST);
$body = '';

foreach (FIELDS as $field => $label) {
    $value = $form[$field] ?? '';

    if ($value === '' && in_array($field, REQUIRED, true)) {
        reply(422, ['error' => "We need more information from you: $label."]);
    }

    $body .= "$label: $value\n\n";
}

if (!PHPMailer::validateAddress($form['planner_email'])) {
    reply(422, ['error' => 'Please type a valid e-mail address.']);
}

// Google recaptcha server side check: without a clear yes from Google nothing gets sent
$answer = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, stream_context_create(['http' => [
    'method'  => 'POST',
    'header'  => 'Content-Type: application/x-www-form-urlencoded',
    'content' => http_build_query(['secret' => RECAPTCHA_SECRET, 'response' => $form['g-recaptcha-response'] ?? '']),
    'timeout' => 10,
]]));

if ($answer === false) {
    error_log('Project form: no answer from Google reCAPTCHA');
    reply(503, ['error' => "We couldn't check the reCAPTCHA, please try again later."]);
}

if ((json_decode($answer, true)['success'] ?? false) !== true) {
    reply(403, ['error' => 'The reCAPTCHA check failed, please try again.']);
}

// Only names as file-upload.php makes them, never a path from the browser
$files = array_filter(
    explode(',', $form['form_files_list'] ?? ''),
    fn ($name) => preg_match(NAME, $name) && is_file(UPLOAD_DIR . $name)
);

$mail = new PHPMailer(true); // Passing `true` enables exceptions

try {
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->Port       = SMTP_PORT;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // For port 465 use ENCRYPTION_SMTPS
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->CharSet    = PHPMailer::CHARSET_UTF8;

    $mail->setFrom(SMTP_USERNAME, FROM_NAME);
    $mail->addAddress(TARGET_EMAIL);
    $mail->addReplyTo($form['planner_email'], $form['planner_name']); // So you can just hit reply

    $mail->Subject = 'New project form';
    $mail->Body    = $body; // Plain text, so nothing in it can act as HTML

    foreach ($files as $name) {
        $mail->addAttachment(UPLOAD_DIR . $name, substr($name, 33)); // Without the random key
    }

    $mail->send();
} catch (Exception $e) {
    error_log('Project form: ' . $e->getMessage()); // The details are for you, not for the visitor
    reply(500, ['error' => "We couldn't send your form, please try again later."]);
}

// The files are in the e-mail now, no need to keep them on the server
foreach ($files as $name) {
    unlink(UPLOAD_DIR . $name);
}

reply(200, ['status' => 'success']);
