<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $uri;

if (file_exists($file) && is_file($file)) {
    return false;
}

error_log("Routing: $uri");
require_once __DIR__ . '/index.php';

