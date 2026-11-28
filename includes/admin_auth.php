<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

function admin_secret(): string {
    return (string)(getenv('ADMIN_PASSWORD') ?: 'sate123-change-me');
}

function admin_token(array $user): string {
    $payload = base64_encode(json_encode([
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'exp' => time() + 28800,
    ], JSON_UNESCAPED_SLASHES));
    return rtrim(strtr($payload, '+/', '-_'), '=') . '.' . hash_hmac('sha256', $payload, admin_secret());
}

function admin_user(): ?array {
    $token = (string)($_COOKIE['satesehat_session'] ?? '');
    if ($token === '' || substr_count($token, '.') !== 1) return null;
    [$payload, $signature] = explode('.', $token, 2);
    $validSignature = hash_hmac('sha256', $payload, admin_secret());
    if (!hash_equals($validSignature, $signature)) return null;
    $json = base64_decode(strtr($payload, '-_', '+/') . str_repeat('=', (4 - strlen($payload) % 4) % 4), true);
    $data = $json ? json_decode($json, true) : null;
    if (!is_array($data) || (int)($data['exp'] ?? 0) < time()) return null;
    try {
        $stmt = db()->prepare('SELECT id, username, full_name, role, is_active FROM app_users WHERE id = ? AND is_active = 1');
        $stmt->execute([(int)$data['id']]);
        $user = $stmt->fetch();
        return $user ?: null;
    } catch (Throwable) { return null; }
}

function admin_require(array $roles = []): array {
    $user = admin_user();
    if (!$user) {
        header('Location: ' . app_url('/admin') . '?login=1');
        exit;
    }
    if ($roles && !in_array((string)$user['role'], $roles, true)) {
        http_response_code(403);
        die('Anda tidak memiliki hak akses untuk fitur ini.');
    }
    return $user;
}

function admin_csrf_token(): string {
    $token = (string)($_COOKIE['satesehat_csrf'] ?? '');
    if ($token === '') {
        $token = bin2hex(random_bytes(32));
        setcookie('satesehat_csrf', $token, ['expires' => time() + 28800, 'path' => '/', 'secure' => isset($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    }
    return $token;
}

function admin_verify_csrf(): void {
    $token = (string)($_POST['csrf'] ?? '');
    if ($token === '' || !isset($_COOKIE['satesehat_csrf']) || !hash_equals($_COOKIE['satesehat_csrf'], $token)) {
        http_response_code(419);
        die('Sesi formulir kedaluwarsa. Muat ulang halaman.');
    }
}

function admin_log(array $user, string $action, ?string $entity = null, $entityId = null, ?string $details = null): void {
    try {
        $stmt = db()->prepare('INSERT INTO activity_logs (user_id, username, action, entity, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user['id'], $user['username'], $action, $entity, $entityId === null ? null : (string)$entityId, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable) {}
}
