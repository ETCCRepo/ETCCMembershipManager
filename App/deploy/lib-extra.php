<?php
// Loaded by lib.php (never opened directly).

// ---- Website access history (Admin -> Access Control): one row per sign-in to any of the club's websites that this
// site can see: Membership Manager sign-ins (password or personal link) and personal-link sign-ins on Car Show, SAM and
// Vette Fest (those sites ask sso-verify.php). Newest first, capped at 2000 rows (data/access-log.json). The other
// sites' rechecks (every ~10 minutes) look the same as sign-ins here, so the same person + site is logged at most once
// per 30 minutes. Link created / emailed / revoked / deleted events are always recorded (event column). Sign-ins to the other sites with their shared password are not visible to this site.
function membership_access_log_file() { return membership_data_dir() . '/access-log.json'; }

function membership_access_log($site, $who, $how, $event = 'Link used') {
    $file = membership_access_log_file();
    $labels = membership_permissions();
    $name = $labels[$site] ?? $site;
    membership_with_lock($file, function () use ($file, $site, $name, $who, $how, $event) {
        $rows = membership_read_json($file, []);
        if (!is_array($rows)) $rows = [];
        $now = time();
        if ($event === 'Link used') foreach ($rows as $r) {
            if (($now - (int)strtotime($r['at'] ?? '1970-01-01')) > 1800) break;
            if (($r['site'] ?? '') === $site && ($r['who'] ?? '') === $who) return;
        }
        array_unshift($rows, ['at' => gmdate('c'), 'site' => $site, 'siteName' => $name, 'who' => $who, 'how' => $how, 'event' => $event]);
        membership_write_json($file, array_slice($rows, 0, 2000));
    });
}

function membership_access_log_list() {
    $rows = membership_read_json(membership_access_log_file(), []);
    return is_array($rows) ? $rows : [];
}

// A waiver PDF's file name as kept on the server: letters, digits, spaces and . _ ( ) # & , ' - only, ending .pdf; '' if not.
function membership_waiver_pdf_name($n) {
    $n = basename(str_replace('\\', '/', (string)$n));
    return (preg_match('/^[A-Za-z0-9 ._()#&,\'\-]{1,160}\.pdf$/i', $n) && strpos($n, '..') === false) ? $n : '';
}

// Id of one found email for waiver-view.php?e=.
function membership_waiver_email_id($e) {
    return substr(sha1((string)(($e['messageId'] ?? '') !== '' ? $e['messageId'] : (($e['date'] ?? '') . '|' . ($e['subject'] ?? '')))), 0, 16);
}

// The result email's list of who had a waiver among the emails found: members whose form is on their profile, and forms
// not yet matched to a member (listed by file name).
function membership_waiver_names_text($emailList) {
    if (!$emailList) return '';
    $members = []; $waiting = [];
    $base = membership_reset_base_url('waiver-view.php');
    $ce = 'https://www.etccwebsite.com/content.aspx?page_id=511&club_id=313652&mm=s&actr=3&member_id=';
    foreach ($emailList as $e) {
        foreach ($e['members'] ?? [] as $n) {
            if (strpos($n, 'waiting: ') === 0) $waiting[substr($n, 9)] = $base . '?e=' . membership_waiver_email_id($e);
            else $members[$n] = isset($e['profiles'][$n]) ? $ce . $e['profiles'][$n] : '';
        }
    }
    $text = "
Waiver ADDED to the member's profile (" . count($members) . " member(s)):
";
    if (!$members) $text .= "  none
";
    foreach ($members as $n => $u) $text .= '  ' . $n . ($u !== '' ? "
    Waiver attachment on their ClubExpress profile (sign in to ClubExpress first): " . $u : '') . "
";
    if ($waiting) {
        $text .= "
Forms not yet added to a member (" . count($waiting) . ") - PDFs stay on the club computer; the link shows the email:
";
        foreach ($waiting as $f => $u) $text .= '  ' . $f . "
    " . $u . "
";
    }
    $text .= "
Waiver emails (" . count($emailList) . ") - sign in to Membership Manager Admin first; the links need it:
";
    foreach ($emailList as $e) {
        $text .= '  ' . ($e['subject'] !== '' ? $e['subject'] : '(no subject)') . "
    View the email: " . $base . '?e=' . membership_waiver_email_id($e) . "
";
    }
    return $text;
}


// The club computer's own log lines for a waiver run, added to the result email (control characters dropped, size capped).
function membership_waiver_log_text($stats) {
    $t = isset($stats['log']) && is_string($stats['log']) ? $stats['log'] : '';
    $t = trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/', '', substr($t, 0, 6000)));
    return $t === '' ? '' : "\n\nClub computer log for this run:\n" . $t;
}

// Recent-runs rows older than $days days are dropped (0 = keep all). A row's 'at' is an ISO time.
function membership_history_purge($hist, $days) {
    if ($days < 1) return $hist;
    $cut = time() - $days * 86400;
    return array_values(array_filter($hist, function ($h) use ($cut) { $t = is_array($h) && isset($h['at']) ? strtotime((string)$h['at']) : false; return $t === false || $t >= $cut; }));
}

// The active, non-role members the club computer matches waiver forms against (by file name): number, name, household.
function membership_waiver_roster() {
    $out = [];
    foreach (membership_roster() as $m) {
        if (!empty($m['isRole']) || strcasecmp((string)($m['status'] ?? ''), 'Active') !== 0) continue;
        $num = (string)($m['memberNumber'] ?? '');
        if ($num === '' || !ctype_digit($num)) continue;
        $out[] = ['number' => $num, 'first' => (string)($m['firstName'] ?? ''), 'last' => (string)($m['lastName'] ?? ''), 'name' => trim(($m['firstName'] ?? '') . ' ' . ($m['lastName'] ?? '')), 'household' => (string)($m['household'] ?? $num)];
    }
    return array_slice($out, 0, 2000);
}

// ---- Reeder Rewards mailing addresses (owner decision 2026-12-28). The roster never holds street addresses, but the email to
// Reeder needs a mailing address, so the import keeps the street ONLY for members enrolled in Reeder Rewards, in its own
// server-only file (data/reeder-addresses.json, never sent to the browser). Other members' streets are discarded.
function membership_reeder_addresses_file() { return membership_data_dir() . '/reeder-addresses.json'; }

function membership_reeder_street($memberNumber) {
    $a = membership_read_json(membership_reeder_addresses_file(), []);
    return is_array($a) ? (string)($a[(string)$memberNumber] ?? '') : '';
}

// Called with the raw members of an import: refreshes the street of every enrolled member found in it.
function membership_reeder_capture_streets($rawMembers) {
    try {
        $enrolled = [];
        foreach (membership_reeder_rows() as $r) $enrolled[(string)($r['memberNumber'] ?? '')] = true;
        if (!$enrolled || !is_array($rawMembers)) return;
        $file = membership_reeder_addresses_file();
        membership_with_lock($file, function () use ($file, $enrolled, $rawMembers) {
            $a = membership_read_json($file, []);
            if (!is_array($a)) $a = [];
            foreach ($rawMembers as $m) {
                $n = is_array($m) ? (string)($m['memberNumber'] ?? '') : '';
                if ($n === '' || !isset($enrolled[$n])) continue;
                $street = membership_clean_str($m['mailingLines'] ?? '');
                if ($street !== '') $a[$n] = $street;
            }
            foreach (array_keys($a) as $n) { if (!isset($enrolled[(string)$n])) unset($a[$n]); } // no longer enrolled: forget it
            return membership_write_json($file, $a);
        });
    } catch (Throwable $e) { /* an address problem must never stop an import */ }
}

// ---- "Resend last email" on the Reeder card: the last test email and the last email to Reeder are kept (data/reeder-last-email.json)
// so either can be sent again exactly as it was, to the same recipients. Resending changes no member's reported status.
function membership_reeder_last_file() { return membership_data_dir() . '/reeder-last-email.json'; }

function membership_reeder_last_save($kind, $to, $cc, $bcc, $subject, $body) {
    $file = membership_reeder_last_file();
    membership_with_lock($file, function () use ($file, $kind, $to, $cc, $bcc, $subject, $body) {
        $d = membership_read_json($file, []);
        if (!is_array($d)) $d = [];
        $d[$kind] = ['at' => gmdate('c'), 'to' => (string)$to, 'cc' => (string)$cc, 'bcc' => (string)$bcc, 'subject' => (string)$subject, 'body' => (string)$body];
        return membership_write_json($file, $d);
    });
}

function membership_reeder_last_get($kind) {
    $d = membership_read_json(membership_reeder_last_file(), []);
    if (is_array($d) && is_array($d[$kind] ?? null)) return $d[$kind];
    if ($kind === 'reeder') {
        // Emails sent before this was recorded: take the newest successful email to the saved Reeder address from the Email log.
        $to = membership_reeder_settings()['toEmail'];
        $rows = membership_read_json(membership_email_log_file(), []);
        if ($to !== '' && is_array($rows)) {
            foreach (array_reverse($rows) as $r) {
                if (!empty($r['ok']) && strcasecmp((string)($r['to'] ?? ''), $to) === 0 && (string)($r['body'] ?? '') !== '') {
                    return ['at' => (string)($r['at'] ?? ''), 'to' => $to, 'cc' => (string)($r['cc'] ?? ''), 'bcc' => (string)($r['bcc'] ?? ''), 'subject' => (string)$r['subject'], 'body' => (string)$r['body']];
                }
            }
        }
    }
    return null;
}

function membership_reeder_last_public() {
    $out = [];
    foreach (['test', 'reeder'] as $k) { $e = membership_reeder_last_get($k); $out[$k] = $e ? ['at' => $e['at'], 'to' => $e['to']] : null; }
    return $out;
}
