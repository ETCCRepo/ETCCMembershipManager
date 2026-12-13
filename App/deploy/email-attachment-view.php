<?php
// Streams the file that would actually be attached to one of the Emails tab's templates right now --
// the admin's uploaded replacement if there is one, else the bundled default -- so it can be checked
// before sending. Admin only: must be signed in with Admin unlocked, same gate as waiver-view.php.
//   email-attachment-view.php?template=<key>
require __DIR__ . '/lib.php';
membership_session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

if (!membership_dev_unlocked()) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' .
        '<title>Sign in first</title><body style="font:15px/1.6 system-ui,sans-serif;max-width:760px;margin:30px auto;padding:0 14px">' .
        '<p>Open the <a href="index.php">Membership Manager</a>, sign in, unlock <b>Admin</b>, then open this link again.</p>';
    exit;
}
membership_dev_touch();

$key = (string)($_GET['template'] ?? '');
$templates = membership_email_templates();
if (!isset($templates[$key])) { http_response_code(404); header('Content-Type: text/plain'); echo 'Unknown email template.'; exit; }
$att = membership_email_resolve_attachment($key, $templates[$key]);
if (!$att) { http_response_code(404); header('Content-Type: text/plain'); echo 'No attachment is set for this email.'; exit; }
list($bytes, $mime, $filename) = $att;
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$filename) . '"');
header('Content-Length: ' . strlen($bytes));
echo $bytes;
