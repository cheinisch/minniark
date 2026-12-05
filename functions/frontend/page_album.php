<?php
// The album assigned to a page (blueprint field "album", value "album:<slug>"), Twig: page_album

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
            $file = basename((string) $file);
            $yml = __DIR__ . '/../../userdata/content/images/' . pathinfo($file, PATHINFO_FILENAME) . '.yml';
            if (!is_file($yml)) continue;

            try {
                $meta = Yaml::parseFile($yml)['image'] ?? [];
            } catch (\Exception $e) {
                error_log("Invalid image metadata $yml: " . $e->getMessage());
                continue;
            }

            $exif = (array) ($meta['exif'] ?? []);
            $images[] = [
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

        return $images === [] ? null : [
            'title' => $album['Name'] ?: $slug,
            'url' => '/album/' . rawurlencode($slug),
            'images' => $images,
        ];
    }

    return null;
}
