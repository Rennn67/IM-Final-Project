<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
const GOOGLE_CLIENT_ID = 'PASTE_YOUR_CLIENT_ID';

function fail(string $msg): void {
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}

// 1. Ask Google: is this token real?
$token = $_POST['credential'] ?? '';
$json  = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token));
if (!$json) fail('Google could not verify your sign-in.');
$g = json_decode($json, true);

// 2. Must be made for OUR app, with a verified email
if (($g['aud'] ?? '') !== GOOGLE_CLIENT_ID)  fail('Invalid token.');
if (($g['email_verified'] ?? '') !== 'true') fail('Your Google email is not verified.');

$googleId = $g['sub'];
$email    = strtolower($g['email']);

// 3. Find the user (CHANGE db() if auth.php uses a different function name)
$pdo = db();
$st  = $pdo->prepare('SELECT * FROM users WHERE google_id = ? OR email = ? LIMIT 1');
$st->execute([$googleId, $email]);
$user = $st->fetch();

if ($user) {
    if (!$user['is_active']) fail('This account is disabled.');
    if (!$user['google_id']) {
        $pdo->prepare('UPDATE users SET google_id = ? WHERE user_id = ?')
            ->execute([$googleId, $user['user_id']]);
    }
} else {
    // New person: create a vendor account
    $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, google_id, role)
                   VALUES (?, ?, ?, ?, ?, 'vendor')")
        ->execute([$g['given_name'] ?? 'New', $g['family_name'] ?? 'Vendor', $email, $passwordHash, $googleId]);
    $st->execute([$googleId, $email]);
    $user = $st->fetch();
}

// 4. Log in using YOUR existing session function
start_user_session($user);

echo json_encode(['ok' => true, 'redirect' => authenticated_home($user)]);