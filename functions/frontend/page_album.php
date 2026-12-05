<?php
// Photos of a page: the assigned album (field "album", value "album:<slug>", Twig: page_album) and single photos
// from the media library (field "photos"), both together as page_photos

use Symfony\Component\Yaml\Yaml;

/** Null without a choice, for unknown albums, albums without photos and password protected ones. */
function get_page_album(string $selection): ?array
{
    if (!str_starts_with($selection, 'album:')) return null;
    $slug = substr($selection, 6);

    foreach (getAlbumList() as $album) {
        if ((string) $album['Slug'] !== $slug) continue;
        if ($album['Password'] !== '') return null;

        $images = [];
        foreach ((array) $album['Images'] as $file) {
            $photo = page_photo((string) $file);
            if ($photo !== null) $images[] = $photo;
        }

        return $images === [] ? null : [
            'title' => $album['Name'] ?: $slug,
            'url' => '/album/' . rawurlencode($slug),
            'images' => $images,
        ];
    }

    return null;
}

/** One photo for a template gallery, null if the file or its metadata is missing. */
function page_photo(string $file): ?array
{
    $file = basename($file);
    $dir = __DIR__ . '/../../userdata/content/images/';
    $yml = $dir . pathinfo($file, PATHINFO_FILENAME) . '.yml';
    if ($file === '' || !is_file($dir . $file) || !is_file($yml)) return null;

    try {
        $meta = Yaml::parseFile($yml)['image'] ?? [];
    } catch (\Exception $e) {
        error_log("Invalid image metadata $yml: " . $e->getMessage());
        return null;
    }

    $exif = (array) ($meta['exif'] ?? []);

    return [
        'file' => get_cacheimage($file),
        'title' => (string) ($meta['title'] ?? ''),
        'url.single' => '/i/' . rawurlencode($file),
        'exif' => array_filter([
            'camera' => $exif['Camera'] ?? '',
            'lens' => $exif['Lens'] ?? '',
            'focal_length' => $exif['Focal Length'] ?? '',
            'aperture' => $exif['Aperture'] ?? '',
            'shutter_speed' => $exif['Shutter Speed'] ?? '',
            'iso' => $exif['ISO'] ?? '',
            'date' => $exif['Date'] ?? '',
        ], fn($value) => is_scalar($value) && (string) $value !== ''),
        'coords' => isset($exif['GPS']['latitude'], $exif['GPS']['longitude'])
            ? sprintf('%.4f, %.4f', $exif['GPS']['latitude'], $exif['GPS']['longitude']) : '',
    ];
}

/** @return array<int, array> the single photos of a page followed by those of its album, without duplicates */
function get_page_photos(array $page): array
{
    $photos = [];
    foreach ((array) ($page['photos'] ?? []) as $file) {
        $photo = is_string($file) ? page_photo($file) : null;
        if ($photo !== null) $photos[$photo['url.single']] = $photo;
    }
    foreach (get_page_album((string) ($page['album'] ?? ''))['images'] ?? [] as $photo) {
        $photos[$photo['url.single']] ??= $photo;
    }

    return array_values($photos);
}
