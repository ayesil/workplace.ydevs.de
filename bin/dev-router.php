<?php

declare(strict_types=1);

// Router for `php -S` (CI E2E only): serve existing files, send the rest to Symfony.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', \PHP_URL_PATH);
if (is_string($path) && '/' !== $path && is_file(__DIR__.'/../public'.$path)) {
    return false;
}

require __DIR__.'/../public/index.php';
