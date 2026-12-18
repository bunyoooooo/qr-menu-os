<?php
declare(strict_types=1);

define('FIREBASE_RTDB_URL', 'https://qr-menu-os-default-rtdb.firebaseio.com');
define('DATA_DB_PATH', __DIR__ . '/../data/db.json');
define('DATA_CFG_PATH', __DIR__ . '/../data/config.json');

function load_json_file(string $path): array {
    if (!file_exists($path)) return [];
    $raw = file_get_contents($path);
    $decoded = $raw ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : [];
}

function firebase_request(string $subPath, string $method = 'GET', $payload = null): array {
    $url = rtrim(FIREBASE_RTDB_URL, '/') . '/' . ltrim($subPath, '/');
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf-8']);
        }
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false || $code >= 400) {
            return ['ok' => false, 'status' => $code, 'error' => $err ?: ('HTTP ' . $code)];
        }
        return ['ok' => true, 'status' => $code, 'data' => json_decode($resp, true)];
    }

    $opts = [
        'http' => [
            'method' => $method,
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "Content-Type: application/json; charset=utf-8\r\n"
        ]
    ];
    if ($payload !== null) {
        $opts['http']['content'] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
    $ctx = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $ctx);
    if ($resp === false) {
        return ['ok' => false, 'status' => 500, 'error' => 'Request failed'];
    }
    return ['ok' => true, 'status' => 200, 'data' => json_decode($resp, true)];
}

function render_head(string $title, array $extraHead = []): void {
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html>\n";
    echo "<html lang=\"ru\">\n";
    echo "<head>\n";
    echo "  <meta charset=\"UTF-8\" />\n";
    echo "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\" />\n";
    echo "  <title>{$safeTitle}</title>\n";
    echo "  <link rel=\"icon\" type=\"image/png\" href=\"assets/favicon.png\" />\n";
    echo "  <link rel=\"apple-touch-icon\" href=\"assets/favicon.png\" />\n";
    echo "  <link rel=\"preconnect\" href=\"https://fonts.googleapis.com\" />\n";
    echo "  <link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin />\n";
    echo "  <link href=\"https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap\" rel=\"stylesheet\" />\n";
    foreach ($extraHead as $line) {
        echo "  {$line}\n";
    }
    echo "  <link rel=\"stylesheet\" href=\"css/styles.css\" />\n";
    echo "</head>\n";
}
