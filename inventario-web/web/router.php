<?php

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$archivo = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(rawurldecode($ruta), '/\\'));
$directorioWeb = realpath(__DIR__);

if (
    PHP_SAPI === 'cli-server'
    && $archivo !== false
    && $directorioWeb !== false
    && is_file($archivo)
    && str_starts_with($archivo, $directorioWeb . DIRECTORY_SEPARATOR)
) {
    return false;
}

require __DIR__ . '/index.php';
