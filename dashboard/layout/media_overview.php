<?php
// Tiles of all albums or all collections (media.php?view=albums|collections)

function media_overview(string $view): void
{
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $isAlbums = $view === 'albums';
    $items = $isAlbums ? getAlbumList() : getCollectionList();
    $heading = languageString($isAlbums ? 'general.albums' : 'general.collections');
    ?>
<h1 class="mb-6 text-lg font-semibold text-black dark:text-white"><?php echo $e($heading); ?> (<?php echo count($items); ?>)</h1>
<div class="flex flex-wrap gap-6 justify-center md:justify-start">
    <?php foreach ($items as $item):
        $slug = (string) $item['slug'];
        $data = $isAlbums ? getAlbumData($slug) : getCollectionData($slug);
        $count = count((array) ($data[$isAlbums ? 'images' : 'albums'] ?? []));
        $cover = basename((string) ($item['image'] ?? ''));
        $src = $cover === '' ? 'img/placeholder.png' : get_cacheimage_dashboard($cover, 'M');
        $url = ($isAlbums ? 'album-detail.php?album=' : 'collection-detail.php?collection=') . rawurlencode($slug); ?>
    <a href="<?php echo $e($url); ?>" class="block w-full md:w-72 overflow-hidden rounded-sm border border-black dark:border-white/10 hover:border-cyan-400">
        <img src="<?php echo $e($src); ?>" alt="" loading="lazy" class="w-full aspect-[3/2] object-cover">
        <div class="flex justify-between gap-3 p-3 text-sm text-black dark:text-white">
            <span class="truncate font-medium"><?php echo $e($item['title']); ?></span>
            <span class="shrink-0 text-black/60 dark:text-gray-400"><?php echo $e(languageString($isAlbums ? 'general.photo_count' : 'general.album_count', [], $count)); ?></span>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php
}
