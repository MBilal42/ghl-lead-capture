<?php

declare(strict_types=1);

require __DIR__ . '/../../src/autoload.php';

use LeadCapture\GoHighLevelClient;
use LeadCapture\LeadCapture;
use LeadCapture\LeadRepository;
use LeadCapture\Notifier;
use LeadCapture\Validator;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'errors' => ['Method not allowed.']]);
    exit;
}

$config = require __DIR__ . '/../../config/config.php';

// Accept both JSON bodies (e.g. from a Facebook Lead Ads relay) and
// standard form posts (e.g. a landing page <form>).
$input = $_POST;
if (empty($input) && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

$capture = new LeadCapture(
    new Validator(),
    new LeadRepository(),
    new GoHighLevelClient($config['ghl']['api_key'], $config['ghl']['location_id']),
    new Notifier($config['notifications']['to'], $config['notifications']['from'])
);

try {
    $result = $capture->handle($input);
} catch (\Throwable $e) {
    error_log('Lead submission failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'errors'  => [$config['debug'] ? $e->getMessage() : 'Something went wrong. Please try again.'],
    ]);
    exit;
}

http_response_code($result['success'] ? 201 : 422);
echo json_encode($result);
