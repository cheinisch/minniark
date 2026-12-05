<?php

// Posts are managed together with the pages.
require_once __DIR__ . '/../functions/function_backend.php';
security_checklogin();

$query = array_intersect_key($_GET, array_flip(['year', 'tag']));

header('Location: pages.php?' . http_build_query(['type' => 'post'] + $query));
exit;
