<?php
/** Добавить / убрать машину из избранного. POST car_id, заголовок X-CSRF-Token. */
declare(strict_types=1);
require __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'error' => 'Нужен POST'], 405);
$user = current_user();
if (!$user) json_response(['ok' => false, 'error' => 'Войдите, чтобы сохранять избранное'], 401);
if (!csrf_valid()) json_response(['ok' => false, 'error' => 'Обновите страницу'], 400);
$car = find_car((int)($_POST['car_id'] ?? 0));
if (!$car) json_response(['ok' => false, 'error' => 'Машина не найдена'], 404);

$st = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND car_id = ?');
$st->execute([$user['id'], $car['id']]);
$favorite = $st->rowCount() === 0;
if ($favorite) {
    db()->prepare('INSERT INTO favorites(user_id, car_id) VALUES (?, ?)')->execute([$user['id'], $car['id']]);
}
json_response(['ok' => true, 'favorite' => $favorite]);
