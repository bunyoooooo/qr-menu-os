<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'health') {
        echo json_encode(['ok' => true, 'php' => PHP_VERSION, 'firebase' => FIREBASE_RTDB_URL]);
        exit;
    }
    $res = firebase_request('/.json');
    if ($res['ok'] && is_array($res['data']) && !empty($res['data']['settings'])) {
        echo json_encode($res['data'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $seed = load_json_file(DATA_DB_PATH);
    if (!empty($seed)) {
        firebase_request('/.json', 'PUT', $seed);
    }
    echo json_encode($seed, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $body = $raw ? json_decode($raw, true) : null;
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
        exit;
    }

    $op = $body['action'] ?? '';
    $payload = $body['payload'] ?? null;

    if ($op === 'saveSection') {
        $section = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($body['section'] ?? ''));
        if ($section === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing section']);
            exit;
        }
        $res = firebase_request('/' . $section . '.json', 'PUT', $payload);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($op === 'replaceDb') {
        $res = firebase_request('/.json', 'PUT', $payload);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($op === 'placeOrder' && is_array($payload) && !empty($payload['id'])) {
        $res = firebase_request('/orders/' . rawurlencode((string)$payload['id']) . '.json', 'PUT', $payload);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($op === 'updateStatus' && is_array($payload) && !empty($payload['orderId'])) {
        $res = firebase_request('/orders/' . rawurlencode((string)$payload['orderId']) . '.json', 'PATCH', [
            'status' => $payload['status'] ?? 'new',
            'updatedAt' => $payload['updatedAt'] ?? (int)(microtime(true) * 1000)
        ]);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
