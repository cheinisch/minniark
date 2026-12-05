<?php


require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();
require_once __DIR__ . '/../../vendor/autoload.php'; // für Yaml

// POST-Daten abholen
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$foldername = trim($_POST['foldername'] ?? '');
$original = trim($_POST['original_foldername'] ?? '');
$cover = trim($_POST['cover'] ?? '');

// Validierung
if (empty($title) || empty($foldername)) {
    die("Titel und Zielordner (foldername) müssen übergeben werden.");
}

$isPublished = false;

if (($_POST['is_published'] ?? '') === 'true') {
    $isPublished = true;
}

$parent = trim($_POST['parent'] ?? '');
$orderInput = trim($_POST['order'] ?? '');
$order = ctype_digit($orderInput) ? (int) $orderInput : null;

$meta = ['title' => $title, 'cover' => $cover, 'is_published' => $isPublished];
if (isset($_POST['template'])) {
    $meta['template'] = trim($_POST['template']);
}

$route = page_store($original === '' ? null : $original, basename($foldername), $parent, $order, $meta, $content);

if ($route === null) {
    http_response_code(400);
    die(htmlspecialchars(languageString('page.save_failed')));
}

sitemap();
header('Location: ../page-detail.php?edit=' . rawurlencode($route));
exit;
