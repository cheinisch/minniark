<?php


    require_once(__DIR__ . '/../../functions/function_backend.php');
    security_checklogin();
    csrf_require();

    $type = $_GET['type'] ?? null;
    $filename = $_GET['filename'] ?? null;
    $albumname = $_GET['albumname'] ?? null;
    $collection = $_GET['collection'] ?? null;

    switch($type) {
        case "img":
            $value = delete_image($filename);
            if($value)
            {
                header("Location: ../media.php");
            }
            break;
        case "essay":
            if (!removeEssay((string) $filename)) {
                http_response_code(400);
                die(htmlspecialchars(languageString('page.delete_failed')));
            }
            sitemap();
            header("Location: " . (($_GET['from'] ?? '') === 'new-pages' ? '../new-pages.php' : '../pages.php?type=post'));
            break;
        case "album_img":
            $result = remove_img_from_album($filename, $albumname);
            if($result)
            {
                header("Location: ../album-detail.php?album=".$albumname);
            }            
            break;
        case "page":
            if (system_url(page_find((string) $filename) ?? []) !== null || !removepage((string) $filename)) {
                http_response_code(400);
                die(htmlspecialchars(languageString('page.delete_failed')));
            }
            sitemap();
            header("Location: " . (($_GET['from'] ?? '') === 'new-pages' ? '../new-pages.php' : '../pages.php'));
            break;
        case "album":
            $result = removeAlbum($albumname);
            if($result)
            {
                header("Location: ../media.php");
            }
            break;
        case "collection":
            removeCollection($filename);
            header("Location: ../media.php");
            break;
        case "removealbumfromcollection":
            removealbumfromcollection($collection, $albumname);
            header("Location: ../collection-detail.php?collection=".$collection);
            break;
    }