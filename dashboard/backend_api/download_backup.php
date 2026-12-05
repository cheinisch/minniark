<?php
// Sends a backup archive to a logged-in admin. The backup folder itself is not public.

require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();
onlyAdmin();

$name = basename((string) ($_GET['file'] ?? ''));
$path = __DIR__ . '/../../backup/' . $name;

if (!minniark_safe_name($name) || !str_ends_with($name, '.zip') || !is_file($path)) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name) . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
while (ob_get_level() > 0) ob_end_clean();
readfile($path);
