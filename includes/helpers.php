<?php
declare(strict_types=1);

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function rupiah(int $amount): string {
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $cfg = require __DIR__ . '/../config/database.php';
    $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (!empty($cfg['ssl']['enabled'])) {
        if ($cfg['ssl']['ca'] !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl']['ca'];
        }
        if ($cfg['ssl']['cert'] !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CERT] = $cfg['ssl']['cert'];
        }
        if ($cfg['ssl']['key'] !== '') {
            $options[PDO::MYSQL_ATTR_SSL_KEY] = $cfg['ssl']['key'];
        }
    }
    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);
    return $pdo;
}

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function app_url(string $path = ''): string {
    $path = '/' . ltrim($path, '/');
    if (getenv('VERCEL') === '1') return $path;

    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
    $projectRoot = realpath(__DIR__ . '/..');
    if ($documentRoot !== false && $projectRoot !== false) {
        $documentRoot = str_replace('\\', '/', rtrim($documentRoot, '\\/'));
        $projectRoot = str_replace('\\', '/', rtrim($projectRoot, '\\/'));
        if (stripos($projectRoot, $documentRoot) === 0) {
            $relative = substr($projectRoot, strlen($documentRoot));
            $base = '/' . trim(str_replace('\\', '/', $relative), '/');
            if ($base !== '/') return rtrim($base, '/') . $path;
        }
    }
    return $path;
}
