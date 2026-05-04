<?php
// api/scan_qr.php
// POST { token: "<scanned string>" }
// Returns JSON { success: bool, message: string, data: {...} }

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config.php';

function json_out($ok, $msg, $data = null) {
    echo json_encode(['success' => (bool)$ok, 'message' => $msg, 'data' => $data]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(false, 'Invalid request method. Use POST.');

// token from QR image (scanned)
$token = trim($_POST['token'] ?? '');
if (empty($token)) json_out(false, 'Missing token.');

// Decrypt
if (!defined('QR_SECRET_KEY') || empty(QR_SECRET_KEY)) json_out(false, 'Server misconfiguration: QR secret not set.');

$parts = explode(':', $token, 2);
if (count($parts) !== 2) json_out(false, 'Invalid token format.');

$iv = base64_decode($parts[0]);
$cipher = base64_decode($parts[1]);
if ($iv === false || $cipher === false) json_out(false, 'Invalid token encoding.');

$key = hash('sha256', QR_SECRET_KEY, true);
$plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
if ($plain === false) json_out(false, 'Decryption failed.');

$payload = json_decode($plain, true);
if (!is_array($payload)) json_out(false, 'Invalid payload.');

$required = ['timetable_id','teacher_id','hour','batch','expires_at','issued_at'];
foreach ($required as $r) if (!isset($payload[$r])) json_out(false, 'Missing payload field: ' . $r);

// Validate expiry
$expires = DateTime::createFromFormat('Y-m-d H:i:s', $payload['expires_at']);
if (!$expires) json_out(false, 'Invalid expiry format.');

$now = new DateTime('now');
if ($expires < $now) json_out(false, 'QR expired.');

$timetable_id = (int)$payload['timetable_id'];

// Optional: check DB that qr_sessions exists and token matches a stored qr_token for security
$q = $conn->prepare("SELECT id, qr_token, expires_at FROM qr_sessions WHERE timetable_id = ? ORDER BY id DESC LIMIT 1");
$q->bind_param("i", $timetable_id);
$q->execute();
$res = $q->get_result();
$row = $res->fetch_assoc();
$q->close();

if (!$row) {
    // Not found in DB — still allow if you want, or deny
    json_out(false, 'QR session not registered on server.');
}

// Compare token strings (encrypted versions). They will differ if stored differently; we saved encrypted token in db.
// We must compare the encrypted token saved in DB with the scanned token string.
if (trim($row['qr_token']) !== $token) {
    json_out(false, 'Token mismatch (possible tampered or old QR).');
}

// All good — return payload to caller
json_out(true, 'QR valid', $payload);
