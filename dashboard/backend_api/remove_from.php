<?php

    require_once(__DIR__ . "/../../functions/function_backend.php");
    security_checklogin();
    csrf_require();


    $filename = $_GET['filename'] ?? null;
    $type = $_GET['type'] ?? null;

    switch($type) {
        case "album":
            delete_image($filename);
            header("Location: ../media.php");
            break;
        case "essay":
            removeEssay((string) $filename);
            header("Location: ../pages.php?type=post");
            break;
    }