<?php
// Public: the Reeder Rewards flyer the admin uploaded (Admin > Reeder Rewards), linked from the opt-in page as "Program details".
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
@include __DIR__ . '/secrets.php';
require __DIR__ . '/lib.php';
$info = membership_reeder_flyer_info();
if (!$info) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'The Reeder Rewards flyer is not available yet.'; exit; }
header('Content-Type: ' . $info['mime']);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . str_replace('"', '', $info['filename']) . '"');
header('Content-Length: ' . filesize(membership_reeder_flyer_file()));
readfile(membership_reeder_flyer_file());
