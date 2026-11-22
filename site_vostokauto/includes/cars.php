<?php
declare(strict_types=1);

const BODY_LABELS = ['sedan' => 'Седан', 'crossover' => 'Кроссовер', 'suv' => 'Внедорожник', 'hatch' => 'Универсал / хэтчбек', 'minivan' => 'Минивэн'];

/**
 * Пропорции кузовов (метры). Из одних и тех же чисел строятся силуэт в каталоге (SVG)
 * и 3D-модель на странице машины (assets/js/car3d.js).
 *  L - длина, W - ширина, wb - колёсная база, r - радиус колеса, sill - низ кузова,
 *  belt - линия окон, roof - крыша, nose/tail - высота носа и кормы,
 *  hood - от носа до лобового стекла, ws - наклон лобового, rr - наклон заднего стекла, deck - длина багажника.
 */
function car_profiles(): array
{
    return [
        'sedan' => ['L' => 4.85, 'W' => 1.85, 'wb' => 2.85, 'r' => 0.34, 'sill' => 0.30, 'belt' => 0.92, 'roof' => 1.44, 'nose' => 0.70, 'tail' => 0.90, 'hood' => 1.30, 'ws' => 0.78, 'rr' => 0.70, 'deck' => 0.95],
        'crossover' => ['L' => 4.55, 'W' => 1.84, 'wb' => 2.70, 'r' => 0.36, 'sill' => 0.40, 'belt' => 1.05, 'roof' => 1.66, 'nose' => 0.86, 'tail' => 1.02, 'hood' => 1.08, 'ws' => 0.70, 'rr' => 0.42, 'deck' => 0.28],
        'suv' => ['L' => 4.95, 'W' => 1.96, 'wb' => 2.90, 'r' => 0.39, 'sill' => 0.46, 'belt' => 1.16, 'roof' => 1.80, 'nose' => 0.98, 'tail' => 1.12, 'hood' => 1.12, 'ws' => 0.58, 'rr' => 0.20, 'deck' => 0.14],
        'hatch' => ['L' => 4.40, 'W' => 1.70, 'wb' => 2.60, 'r' => 0.31, 'sill' => 0.30, 'belt' => 0.90, 'roof' => 1.48, 'nose' => 0.68, 'tail' => 0.92, 'hood' => 1.00, 'ws' => 0.76, 'rr' => 0.24, 'deck' => 0.16],
        'minivan' => ['L' => 4.95, 'W' => 1.85, 'wb' => 3.00, 'r' => 0.34, 'sill' => 0.38, 'belt' => 1.06, 'roof' => 1.94, 'nose' => 0.86, 'tail' => 1.02, 'hood' => 0.66, 'ws' => 0.64, 'rr' => 0.10, 'deck' => 0.10],
    ];
}

/** Силуэт машины сбоку в SVG (лёгкая картинка для каталога вместо фото). */
function car_svg(string $body, string $color, string $class = 'car-svg'): string
{
    $p = car_profiles()[$body] ?? car_profiles()['sedan'];
    $s = 100;                                 // 1 м = 100 единиц SVG
    $top = 2.05;
    $n = fn(float $v): string => number_format($v, 1, '.', '');
    $pt = fn(float $x, float $y): string => $n(($x + $p['L'] / 2 + 0.1) * $s) . ' ' . $n(($top - $y) * $s);
    $h = $p['L'] / 2;
    $fx = $p['wb'] / 2 + 0.05;                // центр переднего колеса
    $rx = -$p['wb'] / 2 + 0.05;               // центр заднего колеса
    $R = $p['r'] + 0.06;                      // радиус колёсной арки
    $arc = fn(float $cx): string => ' L' . $pt($cx - $R, $p['sill']) . ' L' . $pt($cx - $R, $p['r'])
        . ' A' . $n($R * $s) . ' ' . $n($R * $s) . ' 0 0 1 ' . $pt($cx + $R, $p['r']) . ' L' . $pt($cx + $R, $p['sill']);

    $body_d = 'M' . $pt(-$h, $p['sill']) . $arc($rx) . $arc($fx)
        . ' L' . $pt($h - 0.12, $p['sill']) . ' L' . $pt($h, $p['sill'] + 0.12) . ' L' . $pt($h, $p['nose'])
        // капот плавно поднимается к лобовому стеклу, корма скруглена
        . ' Q' . $pt($h - 0.04, $p['nose'] + 0.1) . ' ' . $pt($h - 0.4, $p['nose'] + 0.13)
        . ' Q' . $pt($h - $p['hood'] * 0.7, $p['belt'] - 0.04) . ' ' . $pt($h - $p['hood'] + 0.05, $p['belt'])
        . ' L' . $pt(-$h + $p['deck'] + 0.1, $p['belt']) . ' Q' . $pt(-$h + 0.05, $p['belt'] - 0.01) . ' ' . $pt(-$h, $p['tail']) . ' Z';
    $cabin = implode(' ', [
        $pt($h - $p['hood'], $p['belt']), $pt($h - $p['hood'] - $p['ws'], $p['roof']),
        $pt(-$h + $p['deck'] + $p['rr'], $p['roof']), $pt(-$h + $p['deck'], $p['belt']),
    ]);
    $wheel = fn(float $cx): string =>
        '<circle cx="' . $n(($cx + $h + 0.1) * $s) . '" cy="' . $n(($top - $p['r']) * $s) . '" r="' . $n($p['r'] * $s) . '" fill="#1d2329"/>'
        . '<circle cx="' . $n(($cx + $h + 0.1) * $s) . '" cy="' . $n(($top - $p['r']) * $s) . '" r="' . $n($p['r'] * 0.55 * $s) . '" fill="#aeb8c2"/>';

    return '<svg class="' . e($class) . '" viewBox="0 0 ' . $n(($p['L'] + 0.2) * $s) . ' ' . $n($top * $s)
        . '" role="img" aria-label="' . e(BODY_LABELS[$body] ?? 'Автомобиль') . '">'
        . '<ellipse cx="' . $n(($h + 0.1) * $s) . '" cy="' . $n($top * $s - 3) . '" rx="' . $n($p['L'] * 0.47 * $s) . '" ry="6" fill="rgba(14,34,51,.16)"/>'
        . '<polygon points="' . $cabin . '" fill="#22374a" stroke="' . e($color) . '" stroke-width="7" stroke-linejoin="round"/>'
        . '<path d="' . $body_d . '" fill="' . e($color) . '" stroke="rgba(14,34,51,.35)" stroke-width="1.5" stroke-linejoin="round"/>'
        . $wheel($rx) . $wheel($fx) . '</svg>';
}

/** Демонстрационная 3D-модель - реалистичный концепт-кар со свободной лицензией. */
const DEMO_MODEL = 'assets/models/carconcept.glb';
const DEMO_MODEL_CREDIT = '3D-модель «Car Concept»: Eric Chadwick, Darmstadt Graphics Group, по модели Unity Fan (CC0). '
    . 'Лицензия CC BY 4.0. Источник: Khronos glTF Sample Assets.';
const DEMO_MODEL_URL = 'https://github.com/KhronosGroup/glTF-Sample-Assets/tree/main/Models/CarConcept';

/** Какую 3D-модель показывать: свою модель машины, если она загружена, иначе демонстрационную. */
function car_model(array $car): array
{
    $path = $car['model_path'] ?? '';
    if ($path !== '' && preg_match('#^assets/models/[a-z0-9_\-]+\.glb$#i', $path) && is_file(ROOT_DIR . '/' . $path)) {
        return ['path' => $path, 'credit' => $car['model_credit'], 'demo' => false];
    }
    return ['path' => DEMO_MODEL, 'credit' => DEMO_MODEL_CREDIT, 'demo' => true];
}

function car_title(array $c): string
{
    return $c['brand'] . ' ' . $c['model'];
}

function find_car(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM cars WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * Каталог с фильтрами. Цена «под ключ» считается для каждой машины под город посетителя,
 * поэтому фильтр и сортировка по итоговой цене делаются в PHP после расчёта.
 */
function list_cars(array $f, string $city): array
{
    $where = [];
    $args = [];
    if (!empty($f['country']) && in_array($f['country'], ['JP', 'KR', 'CN'], true)) { $where[] = 'country = ?'; $args[] = $f['country']; }
    if (!empty($f['body']) && isset(BODY_LABELS[$f['body']])) { $where[] = 'body = ?'; $args[] = $f['body']; }
    if (!empty($f['year_from'])) { $where[] = 'year >= ?'; $args[] = (int)$f['year_from']; }
    if (!empty($f['fuel']) && in_array($f['fuel'], ['бензин', 'дизель', 'гибрид'], true)) { $where[] = 'fuel = ?'; $args[] = $f['fuel']; }
    if (!empty($f['q'])) { $where[] = "(brand || ' ' || model) LIKE ?"; $args[] = '%' . $f['q'] . '%'; }
    if (!empty($f['featured'])) { $where[] = 'featured = 1'; }
    $sql = 'SELECT * FROM cars' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    $st = db()->prepare($sql);
    $st->execute($args);

    $out = [];
    foreach ($st->fetchAll() as $car) {
        // цена «от»: самая доступная комплектация
        $best = null;
        foreach (car_trims((int)$car['id']) ?: [null] as $trim) {
            $calc = calculate(car_calc_input(car_with_trim($car, $trim), $city));
            if (!$best || $calc['total'] < $best['total']) $best = $calc;
        }
        $car['total'] = $best['total'];
        $car['util_preferential'] = $best['util_preferential'];
        $car['trims_count'] = count(car_trims((int)$car['id']));
        if (!empty($f['max_total']) && $car['total'] > (int)$f['max_total']) continue;
        $out[] = $car;
    }
    $sort = $f['sort'] ?? 'price';
    usort($out, match ($sort) {
        'price_desc' => fn($a, $b) => $b['total'] <=> $a['total'],
        'year' => fn($a, $b) => $b['year'] <=> $a['year'] ?: $a['total'] <=> $b['total'],
        'mileage' => fn($a, $b) => $a['mileage_km'] <=> $b['mileage_km'],
        default => fn($a, $b) => $a['total'] <=> $b['total'],
    });
    return $out;
}

function favorite_ids(?array $user): array
{
    if (!$user) return [];
    $st = db()->prepare('SELECT car_id FROM favorites WHERE user_id = ?');
    $st->execute([$user['id']]);
    return array_map('intval', array_column($st->fetchAll(), 'car_id'));
}

/** Статусы заказа - этапы пути машины. */
const ORDER_STATUSES = [
    'new' => 'Заявка принята',
    'search' => 'Подбираем варианты',
    'bought' => 'Машина куплена',
    'port' => 'В порту отправления',
    'sea' => 'Плывёт во Владивосток',
    'customs' => 'Растаможка во Владивостоке',
    'road' => 'Едет в ваш город',
    'done' => 'Выдана владельцу',
];
