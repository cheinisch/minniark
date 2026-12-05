<?php

// Never show PHP errors to visitors; they go to the error log instead.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/functions/function_frontend.php';

is_installed();

// LAden von Plugins
$pluginDirs = glob(__DIR__ . '/userdata/plugins/*', GLOB_ONLYDIR);

foreach ($pluginDirs as $pluginDir) {
    $configFile = $pluginDir . '/plugin.json';
    $routeFile  = $pluginDir . '/routes.php';

    if (file_exists($configFile)) {
        $config = json_decode(file_get_contents($configFile), true);
        if (!empty($config['enabled']) && file_exists($routeFile)) {
            require_once $routeFile;
        }
    }
}

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

// use Parsedown;
$Parsedown = new Parsedown();

// Import Yaml
use Symfony\Component\Yaml\Yaml;


$settingsPath = __DIR__ . '/userdata/config/settings.yml';
$settings = [];

if (file_exists($settingsPath)) {
    try {
        $settings = Yaml::parseFile($settingsPath);
    } catch (Exception $e) {
        error_log("YAML-Fehler beim Einlesen der Einstellungen: " . $e->getMessage());
    }
}else{
    error_log("settings.yml not found: " . $settingsPath);
}


$theme = $settings['theme'] ?? 'basic';

// Twig Setup
$loader = new FilesystemLoader(theme_template_dir($theme));
$twig = new Environment($loader, [
    'cache' => __DIR__ . '/cache/pages',
    'auto_reload' => true,
    'debug' => true,
]);

$twig->addExtension(new \Twig\Extension\DebugExtension());



// Routing per URL-Pfad
$uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
$uri = str_replace('image_portfolio/', '', $uri); // falls über Unterordner aufgerufen
$current_path = '/' . $uri;

// images from page folders; those of unpublished pages are only visible with a login
if (str_starts_with($uri, 'page-media/')) {
    require_once __DIR__ . '/functions/session_security.php';
    $parts = array_map('rawurldecode', explode('/', substr($uri, strlen('page-media/'))));
    $file = array_pop($parts);
    $page = page_find(implode('/', $parts));
    $path = $page === null ? null : page_image_path($page, $file);

    if ($path !== null && !$page['is_published']) {
        minniark_session_start();
        if (($_SESSION['loggedin'] ?? false) !== true) $path = null;
    }

    if ($path === null) {
        http_response_code(404);
    } else {
        page_image_send($path);
    }
    exit;
}

// Definiere statische Routen
$routes = [
    '' => 'home.twig',
    'home' => 'home.twig',
    'timeline' => 'timeline.twig',
    'map' => 'map.twig',
    'blog' => 'blog.twig',
    'albums' => 'album.list.twig',
];


include ('functions/twig/twig.php');



// Standardrouten behandeln
if (array_key_exists($uri, $routes)) {
    // title and text of blog, map and timeline come from their page
    if (isset(SYSTEM_PAGES[$uri]) && ($systemPage = $viewPage ?? system_page(page_tree(), $uri)) !== null) {
        unset($systemPage['dir'], $systemPage['file']);
        $systemPage['content'] = page_image_links((new Parsedown())->text($systemPage['content']), $systemPage['slug']);
        $data['page'] = $systemPage;
        $data['title'] = $systemPage['title'];
    }

    switch ($uri) {
        case 'blog':
            $data['posts'] = getBlogPosts();
            break;
        case 'timeline':
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $perPage = 12; // Anzahl der Bilder pro Seite
            $data['fulltimeline'] = getTimelineImagesFromYaml();
            $allImages = getTimelineImagesFromYaml();
            $totalItems = count($allImages);
            $totalPages = ceil($totalItems / $perPage);

            // Begrenzen, damit $page nicht größer als totalPages ist
            $page = max(1, min($page, $totalPages));

            $offset = ($page - 1) * $perPage;
            $pagedImages = array_slice($allImages, $offset, $perPage);

            $data['timeline'] = $pagedImages;
            $data['pagination'] = [
                'current' => $page,
                'total' => $totalPages,
                'has_prev' => $page > 1,
                'has_next' => $page < $totalPages,
            ];
            break;
        case 'map':
            $data['points'] = getGpsPoints();
            break;
        case 'albums':
            $data['albums'] = getGalleryAlbums();
            break;
    }

    echo $twig->render($routes[$uri], $data);
    exit;
}

// Fallback 404
http_response_code(404);
echo $twig->render('404.twig', $data);
