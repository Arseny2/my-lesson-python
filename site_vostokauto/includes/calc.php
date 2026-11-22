<?php
declare(strict_types=1);

/**
 * Расчёт стоимости автомобиля «под ключ» для физического лица (личное пользование).
 *
 * Таможенная пошлина - единая ставка (ЕТС) по Решению Совета ЕЭК № 107 (приложение 5):
 *   до 3 лет  - процент от стоимости, но не меньше N евро за 1 см³;
 *   3-5 лет   - евро за 1 см³ по объёму двигателя;
 *   старше 5  - евро за 1 см³ по повышенной шкале.
 * Таможенный сбор и утильсбор берутся из таблиц тарифов (правятся в панели управления).
 */

/** Пошлина до 3 лет: [верхняя граница стоимости в евро, процент, минимум евро за см³]. */
const DUTY_UNDER_3 = [[8500, 0.54, 2.5], [16700, 0.48, 3.5], [42300, 0.48, 5.5], [84500, 0.48, 7.5], [169000, 0.48, 15.0], [null, 0.48, 20.0]];
/** Пошлина 3-5 лет и старше 5 лет: [верхняя граница объёма см³, евро за см³]. */
const DUTY_3_5 = [[1000, 1.5], [1500, 1.7], [1800, 2.5], [2300, 2.7], [3000, 3.0], [null, 3.6]];
const DUTY_OVER_5 = [[1000, 3.0], [1500, 3.2], [1800, 3.5], [2300, 4.8], [3000, 5.0], [null, 5.7]];

const AGE_LABELS = ['new' => 'до 3 лет', 'mid' => 'от 3 до 5 лет', 'old' => 'старше 5 лет'];

function age_category(int $year): string
{
    $age = (int)date('Y') - $year;   // упрощённо по году выпуска; точно - по дате производства
    return $age < 3 ? 'new' : ($age <= 5 ? 'mid' : 'old');
}

function pick_tier(array $tiers, float $value): array
{
    foreach ($tiers as $t) {
        if ($t[0] === null || $value <= $t[0]) return $t;
    }
    return end($tiers);
}

/** Проверка и нормализация входных данных. Возвращает [данные, ошибки]. */
function calc_input(array $src): array
{
    $err = [];
    $country = strtoupper((string)($src['country'] ?? 'JP'));
    if (!in_array($country, ['JP', 'KR', 'CN'], true)) $err['country'] = 'Выберите страну';

    $price = (float)str_replace([' ', "\u{202F}", "\u{00A0}", ','], ['', '', '', '.'], (string)($src['price'] ?? 0));
    if ($price <= 0) $err['price'] = 'Укажите цену автомобиля в валюте страны';

    $year = (int)($src['year'] ?? 0);
    $maxYear = (int)date('Y');
    if ($year < 1995 || $year > $maxYear) $err['year'] = "Год выпуска - от 1995 до $maxYear";

    $cc = (int)($src['engine_cc'] ?? 0);
    if ($cc < 600 || $cc > 8000) $err['engine_cc'] = 'Объём двигателя - от 600 до 8000 см³';

    $hp = (int)($src['power_hp'] ?? 0);
    if ($hp < 40 || $hp > 1000) $err['power_hp'] = 'Мощность - от 40 до 1000 л. с.';

    $mode = (string)($src['delivery'] ?? 'truck');
    if (!in_array($mode, ['truck', 'rail'], true)) $mode = 'truck';

    $city = (string)($src['city'] ?? DEFAULT_CITY);
    $km = null;
    if ($city === '__custom') {
        $km = (int)($src['custom_km'] ?? -1);
        if ($km < 0 || $km > 15000) $err['custom_km'] = 'Расстояние от Владивостока - от 0 до 15 000 км';
        $cityLabel = trim((string)($src['custom_city'] ?? '')) ?: 'ваш город';
    } elseif (array_key_exists($city, cities())) {
        $km = cities()[$city];
        $cityLabel = $city;
    } else {
        $err['city'] = 'Выберите город из списка или укажите расстояние';
        $cityLabel = $city;
    }

    return [[
        'country' => $country, 'price' => $price, 'year' => $year, 'engine_cc' => $cc, 'power_hp' => $hp,
        'delivery' => $mode, 'city' => $city, 'city_label' => mb_substr($cityLabel, 0, 60), 'km' => $km,
    ], $err];
}

/** Основной расчёт. $in - результат calc_input без ошибок. */
function calculate(array $in, ?array $tariffs = null, ?array $rateInfo = null): array
{
    $t = $tariffs ?? tariffs();
    $ri = $rateInfo ?? rates();
    $r = $ri['rates'];
    $ci = country_info($in['country']);
    $cur = $ci['currency'];
    $ct = $t['countries'][$in['country']];

    $priceRub = $in['price'] * $r[$cur];
    $valueEur = $priceRub / $r['EUR'];
    $cat = age_category($in['year']);
    $cc = $in['engine_cc'];

    // 1. Единая таможенная пошлина
    if ($cat === 'new') {
        [, $pct, $minPerCc] = pick_tier(DUTY_UNDER_3, $valueEur);
        $dutyEur = max($valueEur * $pct, $minPerCc * $cc);
        $dutyNote = sprintf('%d%% стоимости, но не менее %s € за 1 см³', $pct * 100, num($minPerCc, 1));
    } else {
        [, $perCc] = pick_tier($cat === 'mid' ? DUTY_3_5 : DUTY_OVER_5, $cc);
        $dutyEur = $perCc * $cc;
        $dutyNote = sprintf('%s € × %s см³ (%s)', num($perCc, 1), num($cc), AGE_LABELS[$cat]);
    }
    $dutyRub = $dutyEur * $r['EUR'];

    // 2. Таможенный сбор за оформление
    [, $feeRub] = pick_tier($t['customs_fee'], $priceRub);

    // 3. Утилизационный сбор
    $u = $t['util'];
    $preferential = $in['power_hp'] <= $u['pref_max_hp'] && $cc <= $u['pref_max_cc'];
    if ($preferential) {
        $coef = $cat === 'new' ? $u['pref_new'] : $u['pref_old'];
        $utilNote = sprintf('льготная ставка: до %d л. с. и %d см³', $u['pref_max_hp'], $u['pref_max_cc']);
    } else {
        $row = pick_tier($u['commercial'], $cc);
        $coef = $cat === 'new' ? $row[1] : $row[2];
        $utilNote = sprintf('полная ставка: %d л. с. — больше льготных %d', $in['power_hp'], $u['pref_max_hp']);
        if ($cc > $u['pref_max_cc']) $utilNote = sprintf('полная ставка: объём больше %d см³', $u['pref_max_cc']);
    }
    $utilRub = $u['base'] * $coef;

    // 4. Доставка по России
    $d = $t['delivery'][$in['delivery']];
    $km = (int)$in['km'];
    $deliveryRub = $km > 0 ? $d['base'] + $km * $d['per_km'] : 0;
    $deliveryDays = $km > 0 ? (int)ceil($km / $d['km_per_day']) + 1 : 0;

    $lines = [
        ['group' => 'abroad', 'label' => "Цена автомобиля ({$ci['name']})", 'rub' => $priceRub,
         'note' => num($in['price']) . " {$ci['sign']} по курсу " . num($r[$cur] * ($cur === 'KRW' ? 1000 : ($cur === 'JPY' ? 100 : 1)), 2)
                   . ($cur === 'KRW' ? ' ₽ за 1000 ₩' : ($cur === 'JPY' ? ' ₽ за 100 ¥' : ' ₽ за 1 ¥'))],
        ['group' => 'abroad', 'label' => 'Расходы в стране покупки', 'rub' => $ct['local_fees'] * $r[$cur],
         'note' => 'аукционный сбор, доставка до порта, экспортные документы'],
        ['group' => 'abroad', 'label' => 'Морской фрахт до Владивостока', 'rub' => $ct['freight_usd'] * $r['USD'],
         'note' => num($ct['freight_usd']) . ' $ из порта ' . $ci['port']],
        ['group' => 'customs', 'label' => 'Таможенная пошлина', 'rub' => $dutyRub, 'note' => $dutyNote],
        ['group' => 'customs', 'label' => 'Таможенный сбор', 'rub' => (float)$feeRub, 'note' => 'за оформление декларации'],
        ['group' => 'customs', 'label' => 'Утилизационный сбор', 'rub' => $utilRub, 'note' => $utilNote],
        ['group' => 'russia', 'label' => 'Таможенный брокер', 'rub' => (float)$t['russia']['broker'], 'note' => 'подача декларации, сопровождение'],
        ['group' => 'russia', 'label' => 'Порт и склад во Владивостоке', 'rub' => (float)$t['russia']['svh'], 'note' => 'СВХ, хранение, погрузка'],
        ['group' => 'russia', 'label' => 'СБКТС и ЭПТС', 'rub' => (float)$t['russia']['sbkts_epts'], 'note' => 'документы для постановки на учёт'],
        ['group' => 'russia', 'label' => 'Доставка до города: ' . $in['city_label'], 'rub' => $deliveryRub,
         'note' => $km > 0 ? $d['name'] . ', ' . num($km) . ' км' : 'забираете во Владивостоке'],
        ['group' => 'service', 'label' => 'Услуги ВостокАвто', 'rub' => (float)$t['commission_rub'], 'note' => 'подбор, проверка, выкуп, сопровождение'],
    ];

    $groups = ['abroad' => 0.0, 'customs' => 0.0, 'russia' => 0.0, 'service' => 0.0];
    foreach ($lines as &$l) {
        $l['rub'] = round($l['rub']);
        $groups[$l['group']] += $l['rub'];
    }
    unset($l);
    $total = array_sum($groups);
    $days = $ct['buy_days'] + $ct['sea_days'] + $t['customs_days'] + $deliveryDays;

    return [
        'total' => $total,
        'lines' => $lines,
        'groups' => $groups,
        'age' => AGE_LABELS[$cat],
        'util_preferential' => $preferential,
        'customs_value_eur' => round($valueEur),
        'days_min' => $days,
        'days_max' => $days + 10,
        'rates' => ['date' => $ri['date'], 'source' => $ri['source'], 'EUR' => $r['EUR'], $cur => $r[$cur]],
        'as_of' => $t['as_of'],
        'input' => $in,
    ];
}

const GROUP_LABELS = ['abroad' => 'Покупка и фрахт', 'customs' => 'Таможня и утильсбор', 'russia' => 'Расходы в России', 'service' => 'Наши услуги'];

/** Расчёт для машины из каталога. */
function car_calc_input(array $car, string $city, string $delivery = 'truck'): array
{
    return calc_input([
        'country' => $car['country'], 'price' => $car['price_local'], 'year' => $car['year'],
        'engine_cc' => $car['engine_cc'], 'power_hp' => $car['power_hp'], 'city' => $city, 'delivery' => $delivery,
    ])[0];
}
