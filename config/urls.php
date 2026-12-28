<?php
function app_base_url() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($dir, '/');
    if (basename($dir) === 'api') $dir = dirname($dir);
    if ($dir === '/' || $dir === '.') $dir = '';
    $dir = urldecode($dir);
    if ($dir !== '') {
        $dir = implode('/', array_map('rawurlencode', explode('/', $dir)));
    }
    return $https . '://' . $host . $dir;
}

function app_url($path = '') {
    return app_base_url() . '/' . ltrim($path, '/');
}