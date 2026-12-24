<?php

/**
 * Router for PHP's built-in web server (local development only):
 *
 *     php -S 127.0.0.1:8000 -t public bin/router.php
 *
 * Without it, the server answers 404 for /assets/* before Symfony can serve them.
 */
$public = dirname(__DIR__).'/public';
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if ('/' !== $path && !str_contains($path, '..') && !str_ends_with($path, '.php') && is_file($public.$path)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $public.'/index.php';
