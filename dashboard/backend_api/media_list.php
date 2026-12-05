<?php

// Images for the picker of the Markdown editor.
require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();
require_once __DIR__ . '/../../vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

header('Content-Type: application/json');

$images = [];
foreach (glob(__DIR__ . '/../../userdata/content/images/*.yml') as $file) {
    try {
        $image = Yaml::parseFile($file)['image'] ?? [];
    } catch (Exception $e) {
        error_log('media_list: ' . $e->getMessage());
        continue;
    }
    if (empty($image['guid'])) continue;

    // cached size: smaller than the original and without its EXIF data
    $images[] = [
        'src' => '/cache/images/' . $image['guid'] . '_L.jpg',
        'name' => (string) ($image['title'] ?? basename($file, '.yml')),
    ];
}

echo json_encode($images);
