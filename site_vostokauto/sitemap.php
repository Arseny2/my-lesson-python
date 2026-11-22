<?php
/** Карта сайта для поисковиков: адреса строятся от текущего домена, поэтому работает на любом хостинге. */
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/';
$urls = ['index.php' => '1.0', 'catalog.php' => '0.9', 'calculator.php' => '0.9', 'how.php' => '0.7', 'track.php' => '0.5', 'contacts.php' => '0.6', 'order.php' => '0.7'];
foreach (db()->query('SELECT id FROM cars') as $c) $urls['car.php?id=' . $c['id']] = '0.8';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u => $p) echo '  <url><loc>' . e($base . $u) . '</loc><priority>' . $p . "</priority></url>\n";
echo '</urlset>' . "\n";
