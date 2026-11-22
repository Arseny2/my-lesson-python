<?php
/** Выбор города в шапке: запоминаем и возвращаем на ту же страницу. */
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
remember_city(post('city'));
$back = post('back', 'index.php');
$path = ltrim((string)parse_url($back, PHP_URL_PATH), '/');
$query = (string)parse_url($back, PHP_URL_QUERY);
$base = basename($path) ?: 'index.php';
redirect(safe_next($base . ($query ? '?' . $query : ''), 'index.php'));
