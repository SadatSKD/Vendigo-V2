<?php

$public = realpath(__DIR__.'/../public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($public.$path);

if ($file && str_starts_with($file, $public.'/') && is_file($file) && ! str_ends_with($file, '.php')) {
    return false;
}

$env = file_get_contents(__DIR__.'/../.env');
preg_match('/^APP_URL=(.+)$/m', $env, $matches);
$host = parse_url(trim($matches[1]), PHP_URL_HOST);

$_SERVER['HTTP_HOST'] = $host;
$_SERVER['SERVER_NAME'] = $host;
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;

chdir($public);
require $public.'/index.php';
