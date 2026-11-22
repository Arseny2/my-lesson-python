<?php
/** Сохранить расчёт в личный кабинет и зафиксировать курс на 24 часа. */
declare(strict_types=1);
require __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok' => false, 'error' => 'Нужен POST'], 405);
$user = current_user();
if (!$user) json_response(['ok' => false, 'error' => 'Войдите, чтобы сохранять расчёты'], 401);
if (!csrf_valid()) json_response(['ok' => false, 'error' => 'Обновите страницу'], 400);

$src = $_POST;
$car = !empty($src['car_id']) ? find_car((int)$src['car_id']) : null;
if ($car) {
    $src = array_merge($src, ['country' => $car['country'], 'price' => $car['price_local'], 'year' => $car['year'],
                              'engine_cc' => $car['engine_cc'], 'power_hp' => $car['power_hp']]);
}
[$in, $errors] = calc_input($src);
if ($errors) json_response(['ok' => false, 'error' => reset($errors), 'errors' => $errors], 422);
$r = calculate($in);
$title = $car ? car_title($car) . ' ' . $car['year'] : 'Свой расчёт: ' . country_info($in['country'])['name'] . ', ' . $in['year'];
db()->prepare('INSERT INTO calculations(user_id, car_id, title, params, result, total_rub, locked_until) VALUES (?,?,?,?,?,?,?)')
    ->execute([$user['id'], $car['id'] ?? null, $title . ' → ' . $in['city_label'], json_encode($in, JSON_UNESCAPED_UNICODE),
               json_encode($r, JSON_UNESCAPED_UNICODE), $r['total'], date('c', time() + 86400)]);
json_response(['ok' => true, 'id' => (int)db()->lastInsertId()]);
