<?php
/** API расчёта стоимости: GET-параметры формы -> JSON. Используется живым калькулятором (assets/js/app.js). */
declare(strict_types=1);
require __DIR__ . '/../includes/config.php';

// машина из каталога: параметры комплектации берём из базы, а не из формы
[$src, $car, $trim] = calc_source($_GET);
[$in, $errors] = calc_input($src);
if ($errors) json_response(['ok' => false, 'errors' => $errors], 422);
if ($in['city'] !== '__custom') remember_city($in['city']);
$result = calculate($in);
if ($car) {
    // данные комплектации для обновления страницы без перезагрузки
    $result['trim'] = ['id' => $car['trim_id'], 'name' => $car['trim'], 'tier' => $car['tier'], 'engine_cc' => $car['engine_cc'],
        'power_hp' => $car['power_hp'], 'fuel' => $car['fuel'], 'drive' => $car['drive'], 'price_local' => $car['price_local'],
        'features' => trim_features($car['tier'], $car['extra']), 'model' => car_model($car)];
}
json_response(['ok' => true, 'result' => $result]);
