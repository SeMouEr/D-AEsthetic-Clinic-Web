<?php

/**
 * Isolated E2E Router for PHP Built-in Web Server.
 * Serves static files from public/ directly and routes application requests to public/index.php.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicPath = __DIR__.'/../../public'.$uri;

if ($uri !== '/' && is_file($publicPath)) {
    return false;
}

require_once __DIR__.'/../../public/index.php';

