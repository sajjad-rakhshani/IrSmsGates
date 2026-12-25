<?php

$capture_file = getenv('FARAZSMS_CAPTURE_FILE') ?: sys_get_temp_dir() . '/farazsms-capture.json';
$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_')) {
        $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
        $headers[$name] = $value;
    }
}
if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['Content-Type'] = $_SERVER['CONTENT_TYPE'];
}

$record = [
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'uri' => $_SERVER['REQUEST_URI'] ?? '',
    'headers' => $headers,
    'body' => file_get_contents('php://input'),
];
file_put_contents($capture_file, json_encode($record, JSON_UNESCAPED_UNICODE));

$api_key = $headers['Api-Key'] ?? '';
$fail = $api_key === 'bad-api-key';
header('Content-Type: application/json');
if ($fail) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'unauthorized', 'data' => null]);
    return true;
}

http_response_code(200);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$type = str_contains((string) $path, '/pattern') ? 'pattern' : 'simple';
echo json_encode([
    'status' => 'success',
    'message' => '',
    'data' => [
        'id' => 6976329,
        'type' => $type,
        'status' => 'in-queue',
        'metadata' => new stdClass(),
        'schedule' => null,
    ],
]);
return true;
