<?php
// Looks up missing photo countries in small batches, called by media.php after the page has loaded

require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();
header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST required']);
    exit;
}

// the lookups take seconds, other dashboard requests must not wait for the session lock
session_write_close();

echo json_encode(['success' => true] + geocode_missing_countries());
