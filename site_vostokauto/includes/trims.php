<?php
declare(strict_types=1);

/**
 * Комплектации. У каждой машины 3 уровня: базовая (tier 0), средняя (1), топовая (2).
 * Комплектация меняет цену, двигатель, мощность, привод, оснащение и внешний вид 3D-модели
 * (отделка салона, диски, краска; или своя модель .glb, если она загружена).
 */

const TIER_LABELS = ['Базовая', 'Средняя', 'Топовая'];

/** Оснащение каждого уровня - полный список (более дорогие детали заменяют базовые, а не добавляются к ним). */
const TIER_FEATURES = [
    ['Тканевый салон', 'Диски 16–17″', 'Камера заднего вида', 'Адаптивный круиз-контроль', 'Климат-контроль'],
    ['Кожаный салон', 'Диски 18″', 'Камера заднего вида', 'Адаптивный круиз-контроль', 'Климат-контроль',
     'Подогрев сидений и руля', 'Бесключевой доступ', 'Электропривод багажника'],
    ['Кожаный салон с вентиляцией сидений', 'Диски 19″', 'Камеры кругового обзора 360°', 'Адаптивный круиз-контроль',
     'Двухзонный климат-контроль', 'Подогрев сидений и руля', 'Бесключевой доступ', 'Электропривод багажника',
     'Панорамная крыша', 'Премиальная аудиосистема', 'Проекция на лобовое стекло'],
];

function create_trims_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS car_trims (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        car_id INTEGER NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
        tier INTEGER NOT NULL,              -- 0 базовая, 1 средняя, 2 топовая
        name TEXT NOT NULL,
        price_local INTEGER NOT NULL,
        engine_cc INTEGER NOT NULL,
        power_hp INTEGER NOT NULL,
        fuel TEXT NOT NULL,
        drive TEXT NOT NULL,
        extra TEXT NOT NULL DEFAULT '',     -- особенности именно этой комплектации
        model_path TEXT NOT NULL DEFAULT '',
        model_credit TEXT NOT NULL DEFAULT ''
    );
    SQL);
}

/**
 * Комплектации для каталога. Ключ - номер машины в каталоге (id).
 * [название, цена в валюте страны, объём см³, л. с., топливо, привод, особенность]
 */
function seed_trims_data(): array
{
    $p = 'передний'; $a = 'полный'; $r = 'задний';
    return [
        1 => [['e:HEV X', 2350000, 1496, 131, 'гибрид', $p, ''], ['e:HEV Z', 2690000, 1496, 131, 'гибрид', $p, ''],
              ['e:HEV PLaY', 2950000, 1496, 131, 'гибрид', $p, 'Двухцветный кузов и стеклянная крыша']],
        2 => [['Hybrid', 1350000, 1496, 100, 'гибрид', $p, ''], ['Hybrid G', 1590000, 1496, 100, 'гибрид', $p, ''],
              ['Hybrid WxB', 1780000, 1496, 100, 'гибрид', $p, 'Спортивный обвес и тёмные диски']],
        3 => [['X 2.0', 2650000, 1986, 171, 'бензин', $p, ''], ['Adventure 4WD', 3150000, 1986, 171, 'бензин', $a, 'Внедорожный режим трансмиссии'],
              ['G Z package 4WD', 3400000, 1986, 171, 'бензин', $a, 'Динамический полный привод с векторизацией тяги']],
        4 => [['S 2.5', 4300000, 2493, 182, 'бензин', $p, ''], ['SC 2.5', 4800000, 2493, 182, 'бензин', $p, 'Кресла второго ряда с оттоманками'],
              ['Executive Lounge', 5400000, 2493, 182, 'бензин', $p, 'Кресла «бизнес-класса» и экран для второго ряда']],
        5 => [['20S', 2250000, 1997, 156, 'бензин', $p, ''], ['20S Proactive', 2550000, 1997, 156, 'бензин', $p, ''],
              ['25S L Package 4WD', 2900000, 2488, 188, 'бензин', $a, 'Мотор 2.5 л: мощнее 160 л. с. — полный утильсбор']],
        6 => [['Touring', 2350000, 1795, 136, 'бензин', $a, ''], ['X-Break', 2500000, 1795, 136, 'бензин', $a, 'Защитный обвес и водоотталкивающий салон'],
              ['Sport 1.8T', 2750000, 1795, 177, 'бензин', $a, 'Турбомотор 177 л. с. — полный утильсбор']],
        7 => [['Hybrid G', 1950000, 1496, 110, 'гибрид', $p, ''], ['Hybrid Crosstar', 2190000, 1496, 110, 'гибрид', $p, 'Внедорожный стиль кузова'],
              ['Hybrid G Black Style', 2300000, 1496, 110, 'гибрид', $p, 'Чёрная отделка салона и дисков']],
        8 => [['Exclusive 2.2D', 36000000, 2199, 202, 'дизель', $a, ''], ['Prestige 2.2D', 38500000, 2199, 202, 'дизель', $a, ''],
              ['Calligraphy AWD', 41000000, 2199, 202, 'дизель', $a, 'Отделка салона наппой и замшей']],
        9 => [['Prestige 2.5', 29000000, 2497, 194, 'бензин', $p, ''], ['Noblesse 2.5', 31000000, 2497, 194, 'бензин', $a, ''],
              ['Signature 2.5', 32500000, 2497, 194, 'бензин', $a, 'Проекция и камеры в зеркалах']],
        10 => [['Trendy 2.0', 19500000, 1999, 160, 'бензин', $p, ''], ['Noblesse 2.0', 21500000, 1999, 160, 'бензин', $p, ''],
               ['GT 2.5T', 26500000, 2497, 290, 'бензин', $p, 'Турбомотор 290 л. с. — полный утильсбор']],
        11 => [['2.5T', 36000000, 2497, 304, 'бензин', $r, ''], ['2.5T AWD', 39500000, 2497, 304, 'бензин', $a, ''],
               ['3.5T Sport AWD', 46000000, 3470, 380, 'бензин', $a, 'V6 3.5 л: больше 3000 см³']],
        12 => [['Modern 2.0', 24000000, 1999, 156, 'бензин', $p, 'Атмосферный мотор: льготный утильсбор'], ['Inspiration 1.6T', 27800000, 1598, 180, 'бензин', $a, ''],
               ['Inspiration Hybrid', 31000000, 1598, 230, 'гибрид', $a, 'Гибрид 230 л. с.']],
        13 => [['Exclusive 2WD', 145000, 1969, 218, 'бензин', $p, ''], ['Flagship 4WD', 165000, 1969, 238, 'бензин', $a, ''],
               ['Flagship+ 4WD', 175000, 1969, 238, 'бензин', $a, 'Пакет Bose и массаж сидений']],
        14 => [['1.6T', 119000, 1598, 197, 'бензин', $p, ''], ['2.0T 4WD', 139000, 1998, 254, 'бензин', $a, ''],
               ['2.0T 4WD Exceed', 149000, 1998, 254, 'бензин', $a, 'Отделка салона кожей Nappa']],
        15 => [['1.5T Comfort', 72000, 1497, 150, 'бензин', $p, ''], ['1.5T Tech', 82000, 1497, 150, 'бензин', $p, ''],
               ['1.5T Tech Plus', 89000, 1497, 150, 'бензин', $p, 'Автопарковка']],
        16 => [['1.5T Lux', 92000, 1494, 188, 'бензин', $p, ''], ['1.5T Sport', 98000, 1494, 188, 'бензин', $p, 'Активный спойлер'],
               ['2.0T Sport', 118000, 1998, 233, 'бензин', $p, 'Мотор 2.0T 233 л. с.']],
        17 => [['DM-i 51 km', 129000, 1498, 110, 'гибрид', $p, 'Запас хода на электричестве 51 км'], ['DM-i 110 km', 145000, 1498, 110, 'гибрид', $p, ''],
               ['DM-i 110 km Flagship', 155000, 1498, 110, 'гибрид', $p, 'Поворотный экран 15,6″']],
        18 => [['2.0 Elite', 140000, 1987, 177, 'бензин', $p, ''], ['2.0 Deluxe', 152000, 1987, 177, 'бензин', $p, ''],
               ['2.5 Hybrid Premium', 175000, 2487, 218, 'гибрид', $p, 'Гибрид 2.5 л, 218 л. с.']],
    ];
}

function seed_trims(PDO $pdo): void
{
    $st = $pdo->prepare('INSERT INTO car_trims(car_id, tier, name, price_local, engine_cc, power_hp, fuel, drive, extra) VALUES (?,?,?,?,?,?,?,?,?)');
    $exists = $pdo->prepare('SELECT 1 FROM cars WHERE id = ?');
    foreach (seed_trims_data() as $carId => $trims) {
        $exists->execute([$carId]);
        if (!$exists->fetch()) continue;
        foreach ($trims as $tier => $t) $st->execute([$carId, $tier, ...$t]);
    }
}

function car_trims(int $carId): array
{
    $st = db()->prepare('SELECT * FROM car_trims WHERE car_id = ? ORDER BY tier, id');
    $st->execute([$carId]);
    return $st->fetchAll();
}

function find_trim(int $carId, int $trimId): ?array
{
    $st = db()->prepare('SELECT * FROM car_trims WHERE car_id = ? AND id = ?');
    $st->execute([$carId, $trimId]);
    return $st->fetch() ?: null;
}

/** Комплектация по умолчанию - та, что совпадает с названием в карточке машины, иначе средняя. */
function default_trim(array $car, array $trims): ?array
{
    foreach ($trims as $t) if ($t['name'] === $car['trim']) return $t;
    return $trims[min(1, count($trims) - 1)] ?? null;
}

/** Машина с подставленными параметрами комплектации (цена, двигатель, привод, модель). */
function car_with_trim(array $car, ?array $trim): array
{
    if (!$trim) return $car + ['trim_id' => null, 'tier' => 1, 'extra' => ''];
    $car['trim_id'] = (int)$trim['id'];
    $car['tier'] = (int)$trim['tier'];
    $car['trim'] = $trim['name'];
    foreach (['price_local', 'engine_cc', 'power_hp', 'fuel', 'drive', 'extra'] as $k) $car[$k] = $trim[$k];
    if ($trim['model_path'] !== '') { $car['model_path'] = $trim['model_path']; $car['model_credit'] = $trim['model_credit']; }
    return $car;
}

/** Оснащение комплектации: список её уровня + её особенность. */
function trim_features(int $tier, string $extra = ''): array
{
    $out = TIER_FEATURES[$tier] ?? TIER_FEATURES[1];
    if ($extra !== '') $out[] = $extra;
    return $out;
}

/**
 * Параметры расчёта из запроса: если указаны car_id (и trim_id) - берём данные машины из базы,
 * а не из формы, чтобы цену нельзя было подменить.
 * Возвращает [параметры для calc_input, машина или null, комплектация или null].
 */
function calc_source(array $src): array
{
    $car = !empty($src['car_id']) ? find_car((int)$src['car_id']) : null;
    if (!$car) return [$src, null, null];
    $trims = car_trims((int)$car['id']);
    $trim = !empty($src['trim_id']) ? find_trim((int)$car['id'], (int)$src['trim_id']) : null;
    $trim = $trim ?: default_trim($car, $trims);
    $c = car_with_trim($car, $trim);
    return [array_merge($src, ['country' => $c['country'], 'price' => $c['price_local'], 'year' => $c['year'],
                               'engine_cc' => $c['engine_cc'], 'power_hp' => $c['power_hp']]), $c, $trim];
}
