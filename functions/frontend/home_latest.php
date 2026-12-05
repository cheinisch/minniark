<?php
// Latest posts, albums and photos for the start page (Twig: latest_posts, latest_albums, latest_images)

use Symfony\Component\Yaml\Yaml;

/** @return array<int, array> published blog posts, newest first */
function get_latest_posts(int $limit = 3): array
{
    $posts = [];

    foreach (post_list() as $post) {
        if (!$post['is_published']) continue;

        $date = (string) ($post['published_at'] ?: $post['created_at']);
        if ($date > date('Y-m-d')) continue;

        $words = preg_split('/\s+/', trim(strip_tags($post['content'])), -1, PREG_SPLIT_NO_EMPTY);
        $posts[] = [
            'title' => $post['title'],
            'url' => page_url($post['route']),
            'cover' => $post['cover'] === '' ? null : get_cacheimage($post['cover']),
            'date' => $date,
            'tags' => array_values((array) $post['tags']),
            'category' => (string) ($post['category'] ?? ''),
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
 * @return array{albums: array<int, array>, images: array<int, array>} newest first
 */
function get_latest_media(int $albumLimit = 4, int $imageLimit = 12): array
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

        if ($count === 0) continue;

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
