<?php
// Latest posts, albums and photos for the start page (Twig: latest_posts, latest_albums, latest_images)

use Symfony\Component\Yaml\Yaml;

/** @return array<int, array> published blog posts, newest first */
function get_latest_posts(int $limit = 3, ?string $folder = null): array
{
    $posts = [];

    foreach (post_list(null, $folder) as $post) {
        if (!$post['is_published']) continue;

        if ((string) $post['published_at'] > date('Y-m-d')) continue;
        $date = (string) ($post['date'] ?: $post['published_at'] ?: $post['created_at']);

        $words = preg_split('/\s+/', trim(strip_tags($post['content'])), -1, PREG_SPLIT_NO_EMPTY);
        $posts[] = [
            'title' => $post['title'],
            'url' => page_url($post['route']),
            'cover' => $post['cover'] === '' ? null : get_cacheimage($post['cover']),
            'date' => $date,
            'tags' => array_values((array) $post['tags']),
            'category' => (string) ($post['category'] ?? ''),
            'photo_count' => count(get_page_photos($post)),
            'reading_time' => (int) ($post['reading_time'] ?? 0) ?: max(1, (int) ceil(count($words) / 200)),
        ];
    }

    usort($posts, fn($a, $b) => strcmp($b['date'], $a['date']));

    return array_slice($posts, 0, $limit);
}

/**
 * Albums without a password and their photos. Only photos that are part of such an album
 * show up on the start page, other uploads stay private.
 *
 * @param string[]|null $only album slugs for the album list; photos are not filtered
 * @return array{albums: array<int, array>, images: array<int, array>} newest first
 */
function get_latest_media(int $albumLimit = 4, int $imageLimit = 12, ?array $only = null): array
{
    $imageDir = __DIR__ . '/../../userdata/content/images/';
    $albums = [];
    $images = [];

    foreach (getAlbumList() as $album) {
        if ($album['Password'] !== '') continue;

        $count = 0;
        $newest = '';
        $first = null;

        foreach ((array) $album['Images'] as $file) {
            $file = basename((string) $file);
            $yml = $imageDir . pathinfo($file, PATHINFO_FILENAME) . '.yml';
            if (!is_file($yml)) continue;

            try {
                $meta = Yaml::parseFile($yml)['image'] ?? [];
            } catch (\Exception $e) {
                error_log("Invalid image metadata $yml: " . $e->getMessage());
                continue;
            }

            $uploaded = $meta['uploaded_at'] ?? $meta['created_at'] ?? '';
            $uploaded = is_int($uploaded) ? date('Y-m-d H:i:s', $uploaded) : (string) $uploaded;

            $count++;
            $first ??= $file;
            $newest = max($newest, $uploaded);
            $images[$file] ??= [
                'title' => (string) ($meta['title'] ?? ''),
                'thumb' => get_cacheimage($file),
                'url' => '/album/' . rawurlencode($album['Slug']) . '/' . rawurlencode($file),
                'uploaded_at' => $uploaded,
            ];
        }

        if ($count === 0 || ($only !== null && !in_array($album['Slug'], $only, true))) continue;

        $albums[] = [
            'title' => $album['Name'] ?: $album['Slug'],
            'url' => '/album/' . rawurlencode($album['Slug']),
            'cover' => get_cacheimage($album['HeadImage'] ?: $first),
            'count' => $count,
            'date' => substr($newest, 0, 10),
        ];
    }

    usort($albums, fn($a, $b) => strcmp($b['date'], $a['date']));
    usort($images, fn($a, $b) => strcmp($b['uploaded_at'], $a['uploaded_at']));

    return ['albums' => array_slice($albums, 0, $albumLimit), 'images' => array_slice($images, 0, $imageLimit)];
}

/**
 * Start page data for the folders chosen in the theme blueprint "home":
 * blog = "page:<route>", albums = "collection:<slug>". Without a choice: the blog and all albums.
 * hero = image file name; it replaces home_image of the start page settings.
 */
function get_home_latest(array $selection): array
{
    $id = fn(string $key, string $kind): ?string
        => str_starts_with((string) ($selection[$key] ?? ''), "$kind:") ? substr($selection[$key], strlen($kind) + 1) : null;

    $pages = page_tree();
    $blog = $id('blog', 'page');
    if ($blog === null || !isset($pages[$blog])) $blog = blog_route($pages);

    $collection = $id('albums', 'collection');
    $only = null;
    $albumsUrl = '/albums';
    if ($collection !== null && $collection === basename($collection)) {
        $file = __DIR__ . "/../../userdata/content/collection/$collection.yml";
        if (is_file($file)) {
            try {
                $only = array_values((array) (Yaml::parseFile($file)['collection']['albums'] ?? []));
                $albumsUrl = '/collection/' . rawurlencode($collection);
            } catch (\Exception $e) {
                error_log("Invalid collection $file: " . $e->getMessage());
            }
        }
    }

    $media = get_latest_media(4, 12, $only);

    $hero = basename((string) ($selection['hero'] ?? ''));
    $heroUrl = $hero !== '' && is_file(__DIR__ . "/../../userdata/content/images/$hero") ? get_cacheimage($hero) : null;

    return ($heroUrl === null ? [] : ['home_image' => $heroUrl]) + [
        'latest_posts' => get_latest_posts(3, $blog),
        'latest_posts_url' => $blog === null ? '/blog' : page_url($blog),
        'latest_albums' => $media['albums'],
        'latest_albums_url' => $albumsUrl,
        'latest_images' => $media['images'],
    ];
}
