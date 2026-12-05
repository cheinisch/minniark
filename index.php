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
$loader = new FilesystemLoader(__DIR__ . '/userdata/template/'.$theme);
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
        $systemPage['content'] = (new Parsedown())->text($systemPage['content']);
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
