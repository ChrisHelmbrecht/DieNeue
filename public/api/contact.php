<?php
/*
 * Kontaktformular – Versand per PHP mail() über den Plesk-Mailserver.
 * Erwartet POST (multipart/form-data) mit name, email, company, topic, message, _gotcha (Honeypot).
 * Antwortet mit JSON {ok:true} oder {ok:false, error:"…"}.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$TO       = 'info@dieneue.social';
$FROM     = 'info@dieneue.social';   // muss zur Domain passen (SPF/DKIM), Absender des Kunden kommt als Reply-To
$SUBJECT  = 'Anfrage über dieneue.social';
$MAX_LEN  = 5000;

function fail(string $msg, int $code = 400): never {
  http_response_code($code);
  echo json_encode(['ok' => false, 'error' => $msg]);
  exit;
}

// Gespeicherte Anfragen nach 90 Tagen löschen (Datenschutzerklärung, Abschnitt 5). Läuft bei jedem Aufruf, auch bei Spam-Bots.
// Zeilen ohne lesbares Datum (z. B. die Kopfzeile) bleiben stehen.
function purge_old(string $file, int $days = 90): void {
  if (!is_file($file) || !($fh = @fopen($file, 'r+'))) return;
  if (flock($fh, LOCK_EX)) {
    $limit = time() - $days * 86400;
    $keep = fopen('php://temp', 'w+');
    $removed = 0;
    if (fread($fh, 3) === "\xEF\xBB\xBF") fwrite($keep, "\xEF\xBB\xBF"); else rewind($fh);
    while (($row = fgetcsv($fh, null, ';', '"', '\\')) !== false) {
      if ($row === [null]) continue;
      $date = DateTime::createFromFormat('d.m.Y H:i', (string)$row[0]);
      if ($date && $date->getTimestamp() < $limit) { $removed++; continue; }
      fputcsv($keep, $row, ';', '"', '\\');
    }
    if ($removed) { rewind($keep); rewind($fh); ftruncate($fh, 0); stream_copy_to_stream($keep, $fh); fflush($fh); }
    fclose($keep);
    flock($fh, LOCK_UN);
  }
  fclose($fh);
}
$logDir  = dirname(__DIR__, 2) . '/private';
$logFile = $logDir . '/kontakt-anfragen.csv';
purge_old($logFile);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('method', 405);
if (!empty($_POST['_gotcha'])) { echo json_encode(['ok' => true]); exit; } // Bot: still "ok" zurückgeben

$clean = fn(string $k, int $max = 200): string => trim(mb_substr(strip_tags((string)($_POST[$k] ?? '')), 0, $max));
$name    = $clean('name');
$email   = $clean('email');
$company = $clean('company');
$topic   = $clean('topic');
$message = $clean('message', $MAX_LEN);

if ($name === '' || $message === '') fail('missing');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('email');
if (preg_match('/[\r\n]/', $name . $email . $topic)) fail('header'); // Header-Injection

// Rate-Limit: max. 5 Anfragen pro Stunde. Gespeichert wird nur ein Hash der IP, Dateien älter als 1 h werden gelöscht.
$dir = sys_get_temp_dir();
foreach (glob($dir . '/dieneue-contact-*.txt') ?: [] as $old) { if (filemtime($old) < time() - 3600) @unlink($old); }
$bucket = $dir . '/dieneue-contact-' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . date('Y-m-d')) . '.txt';
$hits = is_file($bucket) ? array_filter(array_map('intval', file($bucket)), fn($t) => $t > time() - 3600) : [];
if (count($hits) >= 5) fail('rate', 429);
$hits[] = time();
@file_put_contents($bucket, implode("\n", $hits));

// Spamfilter. Treffer werden nicht gemailt, aber in der CSV mit Grund markiert, damit nichts verloren geht.
// Echte Besucher sehen eine Fehlermeldung und können die Nachricht ändern oder direkt mailen.
$raw  = implode(' ', array_map(fn($k) => (string)($_POST[$k] ?? ''), ['name', 'company', 'message']));
$secs = $_POST['_t'] ?? null; // Sekunden seit Seitenaufruf, setzt das Skript im Formular
$spam = match (true) {
  (bool)preg_match('~https?://|www\.|\[url~i', $raw)      => 'Link',
  mb_strtolower($company) === 'google'                    => 'Firma google',
  $topic === ''                                           => 'kein Thema',      // das echte Formular schickt immer eins mit
  !is_numeric($secs) || (int)$secs < 3                    => 'zu schnell',      // Bots ohne Browser oder Absenden in unter 3 s
  default                                                 => null,
};

$body = implode("\n", [
  "Name:    $name",
  "Firma:   $company",
  "E-Mail:  $email",
  "Thema:   $topic",
  "",
  $message,
  "",
  "— gesendet " . date('d.m.Y H:i') . " über das Kontaktformular auf dieneue.social",
]);

$headers = [
  "From: Die Neue Website <$FROM>",
  "Reply-To: $name <$email>",
  "MIME-Version: 1.0",
  "Content-Type: text/plain; charset=UTF-8",
  "Content-Transfer-Encoding: 8bit",
  "X-Mailer: dieneue-contact",
];
$subject = '=?UTF-8?B?' . base64_encode("$SUBJECT: $topic") . '?=';

$sent = $spam === null && mail($TO, $subject, $body, implode("\r\n", $headers), "-f$FROM");

// Jede Anfrage zusätzlich speichern – auch wenn der Mailversand scheitert, geht nichts verloren.
// Datei liegt außerhalb der Website (<Webspace>/private), wird von Deployments nicht angefasst.
if (is_dir($logDir) && is_writable($logDir)) {
  $isNew = !is_file($logFile);
  if ($fh = @fopen($logFile, 'a')) {
    if (flock($fh, LOCK_EX)) {
      if ($isNew) { fwrite($fh, "\xEF\xBB\xBF"); fputcsv($fh, ['Datum', 'Name', 'Firma', 'E-Mail', 'Thema', 'Nachricht', 'Mail versendet'], ';'); }
      $safe = fn(string $v): string => preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // keine Formeln in Excel
      fputcsv($fh, array_map($safe, [date('d.m.Y H:i'), $name, $company, $email, $topic, $message, $spam !== null ? "SPAM ($spam)" : ($sent ? 'ja' : 'NEIN')]), ';');
      flock($fh, LOCK_UN);
    }
    fclose($fh);
  }
}
if ($spam !== null) fail($spam === 'Link' ? 'links' : 'spam', 422);
if (!$sent) error_log("dieneue contact: mail() fehlgeschlagen für Anfrage von $email");

if (!$sent) fail('send', 500);
echo json_encode(['ok' => true]);
