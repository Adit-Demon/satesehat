<?php
declare(strict_types=1);

function load_project_env(): void {
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) return;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$name, $value] = array_map('trim', explode('=', $line, 2));
        if ($name === '') continue;
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if (getenv($name) === false) putenv($name . '=' . $value);
        if (!array_key_exists($name, $_ENV)) $_ENV[$name] = $value;
    }
}

load_project_env();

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
        PDO::ATTR_TIMEOUT => 8,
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

function app_asset(string $path): string {
    $url = app_url($path);
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $version = is_file($file) ? (string)filemtime($file) : '1';
    return $url . '?v=' . $version;
}

function upload_image_to_imgbb(string $temporaryFile, string $fileName): string {
    $apiKey = trim((string)(getenv('IMGBB_API_KEY') ?: ''));
    if ($apiKey === '') throw new RuntimeException('IMGBB_API_KEY belum dikonfigurasi.');

    $imageData = base64_encode((string)file_get_contents($temporaryFile));
    if ($imageData === '') throw new RuntimeException('Gambar tidak dapat dibaca.');

    $postData = http_build_query([
        'key' => $apiKey,
        'image' => $imageData,
        'name' => pathinfo($fileName, PATHINFO_FILENAME),
    ]);

    $curl = curl_init('https://api.imgbb.com/1/upload');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false || $curlError !== '') throw new RuntimeException('Gagal menghubungi ImgBB: ' . $curlError);

    $payload = json_decode((string)$response, true);
    if ($status < 200 || $status >= 300 || !is_array($payload) || empty($payload['success'])) {
        $message = is_array($payload) ? (string)($payload['error']['message'] ?? 'Upload ImgBB ditolak.') : 'Upload ImgBB gagal.';
        throw new RuntimeException($message);
    }

    $url = trim((string)($payload['data']['url'] ?? $payload['data']['display_url'] ?? ''));
    if ($url === '') throw new RuntimeException('ImgBB tidak mengembalikan URL gambar.');
    return $url;
}

function product_image_url(?string $image): string {
    $image = trim((string)$image);
    if ($image === '') return app_url('/assets/img/products/original.svg');
    if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, 'data:image/')) return $image;
    return app_asset('/assets/img/products/' . ltrim($image, '/'));
}
