<?php
// Images in the folder of a page: list and preview (GET), upload and delete (POST).

require_once __DIR__ . '/../../functions/function_backend.php';
security_checklogin();

const PAGE_IMAGE_MAX_BYTES = 25 * 1024 * 1024;
const PAGE_IMAGE_MAX_PIXELS = 60_000_000;
const PAGE_IMAGE_MAX_SIDE = 2560;

$json = function (array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
};

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$page = page_find((string) ($_REQUEST['page'] ?? ''));
if ($page === null) $json(['success' => false, 'error' => 'Unknown page'], 404);

if ($method === 'GET') {
    if (!isset($_GET['file'])) $json(['success' => true, 'images' => page_images($page)]);

    $path = page_image_path($page, (string) $_GET['file']);
    if ($path === null) $json(['success' => false, 'error' => 'Unknown file'], 404);
    page_image_send($path);
    exit;
}

if ($method !== 'POST') $json(['success' => false, 'error' => 'Method not allowed'], 405);

if (($_POST['action'] ?? '') === 'delete') {
    $path = page_image_path($page, (string) ($_POST['file'] ?? ''));
    if ($path === null || !unlink($path)) $json(['success' => false, 'error' => 'Could not delete'], 400);
    $json(['success' => true]);
}

$upload = $_FILES['file'] ?? null;
if (!$upload || $upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > PAGE_IMAGE_MAX_BYTES) {
    $json(['success' => false, 'error' => 'Upload failed or file too large'], 400);
}

$extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
$info = @getimagesize($upload['tmp_name']);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

if (!isset(PAGE_IMAGE_TYPES[$extension]) || $info === false || $mime !== PAGE_IMAGE_TYPES[$extension]
    || $info[0] * $info[1] > PAGE_IMAGE_MAX_PIXELS) {
    $json(['success' => false, 'error' => 'Not a supported image'], 400);
}

$base = generateSlug(pathinfo($upload['name'], PATHINFO_FILENAME));
$base = trim(preg_replace('/[^a-z0-9_\-]+/', '-', strtolower($base)), '-') ?: 'image';
$name = "$base.$extension";
for ($i = 1; file_exists($page['dir'] . "/$name"); $i++) $name = "$base-$i.$extension";
$target = $page['dir'] . "/$name";

// Apache must not serve page folders directly, drafts keep their images private
$guard = pages_base_dir() . '/.htaccess';
if (!is_file($guard)) file_put_contents($guard, "Require all denied\n");

// re-encoding drops EXIF data such as the GPS position; GIFs stay untouched to keep animations
if ($extension === 'gif') {
    $saved = move_uploaded_file($upload['tmp_name'], $target);
} else {
    ini_set('memory_limit', '512M');
    $image = @imagecreatefromstring((string) file_get_contents($upload['tmp_name']));
    $saved = false;

    if ($image !== false) {
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($upload['tmp_name'])['Orientation'] ?? 1] ?? 0;
            if ($angle !== 0) $image = imagerotate($image, $angle, 0);
        }

        $longest = max(imagesx($image), imagesy($image));
        if ($longest > PAGE_IMAGE_MAX_SIDE) {
            $image = imagescale($image, (int) round(imagesx($image) * PAGE_IMAGE_MAX_SIDE / $longest),
                (int) round(imagesy($image) * PAGE_IMAGE_MAX_SIDE / $longest));
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $saved = match ($mime) {
            'image/png' => imagepng($image, $target),
            'image/webp' => imagewebp($image, $target, 88),
            default => imagejpeg($image, $target, 88),
        };
    }
}

if (!$saved) $json(['success' => false, 'error' => 'Could not save the image'], 500);

$json(['success' => true, 'file' => $name]);
