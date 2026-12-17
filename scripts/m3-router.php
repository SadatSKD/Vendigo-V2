<?php

// Codespaces terminates TLS before forwarding the private development port.
$public = realpath(__DIR__.'/../public');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath($public.$path);
if ($file && str_starts_with($file, $public.'/') && is_file($file) && ! str_ends_with($file, '.php')) {
    return false;
}
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
chdir($public);
require $public.'/index.php';
