<?php
/** API расчёта стоимости: GET-параметры формы -> JSON. Используется живым калькулятором (assets/js/app.js). */
declare(strict_types=1);
require __DIR__ . '/../includes/config.php';

$src = $_GET;
// машина из каталога: берём её параметры из базы, а не из формы
if (!empty($src['car_id']) && ($car = find_car((int)$src['car_id']))) {
    $src = array_merge($src, ['country' => $car['country'], 'price' => $car['price_local'], 'year' => $car['year'],
                              'engine_cc' => $car['engine_cc'], 'power_hp' => $car['power_hp']]);
}
[$in, $errors] = calc_input($src);
if ($errors) json_response(['ok' => false, 'errors' => $errors], 422);
if ($in['city'] !== '__custom') remember_city($in['city']);
json_response(['ok' => true, 'result' => calculate($in)]);
