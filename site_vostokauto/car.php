<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$base = find_car((int)get_param('id'));
if (!$base) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
if (get_param('city') !== '') remember_city(get_param('city'));   // форма без JavaScript
$city = current_city();
$delivery = get_param('delivery') === 'rail' ? 'rail' : 'truck';

$trims = car_trims((int)$base['id']);
$trim = (get_param('trim_id') !== '' ? find_trim((int)$base['id'], (int)get_param('trim_id')) : null) ?? default_trim($base, $trims);
$car = car_with_trim($base, $trim);
$r = calculate(car_calc_input($car, $city, $delivery));
// цена под ключ каждой комплектации - для карточек выбора
$trimTotals = [];
foreach ($trims as $t) {
    $tc = calculate(car_calc_input(car_with_trim($base, $t), $city, $delivery));
    $trimTotals[(int)$t['id']] = $tc;
}
$ci = country_info($car['country']);
$isFav = in_array((int)$car['id'], favorite_ids(current_user()), true);
$title = car_title($car) . ' ' . $car['year'];

page_header([
    'title' => $title . ' ' . $ci['in'] . ': комплектации и цена под ключ',
    'description' => "{$title}: " . count($trims) . ' ' . plural(count($trims), 'комплектация', 'комплектации', 'комплектаций')
        . ' с ценой под ключ до ' . $city . ' — таможня, утильсбор и доставка. 3D-просмотр снаружи и изнутри.',
    'keywords' => mb_strtolower("{$car['brand']} {$car['model']} {$ci['in']}, {$car['model']} комплектации, купить {$car['model']} под ключ, растаможка {$car['model']}, {$car['brand']} цена"),
    'active' => 'catalog',
    'three' => true,
]);
?>
<section class="car-hero">
  <div class="container">
    <nav aria-label="Навигационная цепочка" class="small mb-2"><a href="catalog.php" style="color:#b8c7d2">Каталог</a> <span style="color:#5b7183">/</span> <span style="color:#8ea3b3"><?= e($ci['name']) ?></span></nav>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <h1 class="mb-1"><?= e($title) ?></h1>
        <p class="mb-0" style="color:#b8c7d2">Комплектация <span data-out="trim-name"><?= e($car['trim']) ?></span>, <?= e($car['color_name']) ?>, пробег <?= num($car['mileage_km']) ?> км</p>
      </div>
      <button class="btn btn-line-light fav-wide" type="button" data-car="<?= (int)$car['id'] ?>"
              aria-pressed="<?= $isFav ? 'true' : 'false' ?>"><?= $isFav ? 'В избранном' : 'В избранное' ?></button>
    </div>
    <div class="stage-wrap">
      <?= car_stage($car, 'car3d') ?>
      <div class="view-toggle" data-views-for="car3d" role="group" aria-label="Ракурс" hidden>
        <button type="button" data-view="outside" aria-pressed="true">Снаружи</button>
        <button type="button" data-view="inside" aria-pressed="false">Изнутри</button>
      </div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <span class="small" style="color:#8ea3b3">Цвет кузова: <span id="car3d-color"><?= e($car['color_name']) ?></span></span>
      <?= car_swatches($car, 'car3d') ?>
    </div>
    <?= model_credit($car) ?>
  </div>
</section>

<section class="section-tight" id="trims">
  <div class="container">
    <h2>Комплектации</h2>
    <p style="color:var(--steel)">Цена под ключ в городе <span data-out="city"><?= e($city) ?></span>. Выберите комплектацию — изменятся расчёт, характеристики и машина в 3D.</p>
    <div class="trim-grid" role="radiogroup" aria-label="Комплектация">
      <?php foreach ($trims as $t): $tc = $trimTotals[(int)$t['id']]; $checked = (int)$t['id'] === (int)$car['trim_id']; ?>
        <label class="trim-card">
          <input type="radio" name="trim_id" value="<?= (int)$t['id'] ?>" form="carCalcForm"<?= $checked ? ' checked' : '' ?>>
          <span class="trim-tier"><?= e(TIER_LABELS[(int)$t['tier']] ?? '') ?></span>
          <span class="trim-name"><?= e($t['name']) ?></span>
          <span class="trim-spec"><?= num($t['engine_cc'] / 1000, 1) ?> л, <?= (int)$t['power_hp'] ?> л. с., <?= e($t['fuel']) ?>, привод <?= e($t['drive']) ?></span>
          <?php if ($t['extra']): ?><span class="trim-extra"><?= e($t['extra']) ?></span><?php endif ?>
          <span class="trim-price" data-trim-total="<?= (int)$t['id'] ?>"><?= rub($tc['total']) ?></span>
          <span class="badge-util <?= $tc['util_preferential'] ? 'ok' : 'full' ?>" data-trim-util="<?= (int)$t['id'] ?>"><?= $tc['util_preferential'] ? 'льготный утильсбор' : 'полный утильсбор' ?></span>
        </label>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section-tight pt-0">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="panel" id="carCalc">
          <h2 class="h3">Цена под ключ</h2>
          <form id="carCalcForm" data-live-calc="carCalc" data-no-submit method="get" action="car.php" class="row g-3 align-items-end">
            <input type="hidden" name="id" value="<?= (int)$car['id'] ?>">
            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
            <div class="col-sm-6">
              <label class="form-label" for="cCity">Город получения</label>
              <select class="form-select" id="cCity" name="city"><?= city_options($city) ?></select>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="cDelivery">Доставка от Владивостока</label>
              <select class="form-select" id="cDelivery" name="delivery">
                <option value="truck"<?= $delivery === 'truck' ? ' selected' : '' ?>>Автовоз — быстрее</option>
                <option value="rail"<?= $delivery === 'rail' ? ' selected' : '' ?>>Железная дорога — дешевле на дальние расстояния</option>
              </select>
            </div>
            <noscript><div class="col-12"><button class="btn btn-sea">Пересчитать</button></div></noscript>
          </form>

          <p class="ticket-total mt-4" data-out="total" aria-live="polite"><?= rub($r['total']) ?></p>
          <p class="ticket-sub mb-1">комплектация <span data-out="trim-name"><?= e($car['trim']) ?></span>, город <span data-out="city"><?= e($city) ?></span>, срок <span data-out="days"><?= $r['days_min'] ?>–<?= $r['days_max'] ?> дней</span>.
            Возраст для таможни: <span data-out="age"><?= e($r['age']) ?></span>.
            <span data-out="util" class="badge-util <?= $r['util_preferential'] ? 'ok' : 'full' ?>"><?= $r['util_preferential'] ? 'льготный утильсбор' : 'полный утильсбор' ?></span></p>
          <?= cost_bar($r['groups'], $r['total']) ?>
          <?= cost_legend() ?>
          <table class="breakdown mt-2">
            <tbody data-out="lines"><?= breakdown_rows($r) ?></tbody>
            <tfoot><tr><td>Итого под ключ</td><td data-out="total"><?= rub($r['total']) ?></td></tr></tfoot>
          </table>
          <p class="small mt-3 mb-0" style="color:var(--steel)" data-out="rates">Курс: <?= e($r['rates']['source']) ?> на <?= e($r['rates']['date']) ?>. Тарифы на <?= e($r['as_of']) ?>.</p>
          <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-crane" data-order-link href="order.php?car=<?= (int)$car['id'] ?>&amp;trim_id=<?= (int)$car['trim_id'] ?>">Хочу эту машину</a>
            <button class="btn btn-line" type="button" data-save-calc="carCalcForm" data-status="saveStatus">Сохранить расчёт и зафиксировать курс</button>
          </div>
          <p class="small mt-2 mb-0" id="saveStatus" role="status"></p>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="panel">
          <h2 class="h3">Характеристики</h2>
          <table class="spec-table">
            <tr><th>Страна покупки</th><td><?= e($ci['name']) ?>, порт <?= e($ci['port']) ?></td></tr>
            <tr><th>Комплектация</th><td data-spec="name"><?= e($car['trim']) ?></td></tr>
            <tr><th>Год выпуска</th><td><?= (int)$car['year'] ?></td></tr>
            <tr><th>Двигатель</th><td data-spec="engine"><?= num($car['engine_cc']) ?> см³, <?= e($car['fuel']) ?></td></tr>
            <tr><th>Мощность</th><td data-spec="power"><?= (int)$car['power_hp'] ?> л. с.</td></tr>
            <tr><th>Привод</th><td data-spec="drive"><?= e($car['drive']) ?></td></tr>
            <tr><th>Кузов</th><td><?= e(BODY_LABELS[$car['body']]) ?></td></tr>
            <tr><th>Пробег</th><td><?= num($car['mileage_km']) ?> км</td></tr>
            <tr><th>Цена в стране покупки</th><td data-spec="price" data-sign="<?= e($ci['sign']) ?>"><?= num($car['price_local']) ?> <?= $ci['sign'] ?></td></tr>
          </table>
          <h3 class="h6 mt-4">Оснащение</h3>
          <ul class="features" data-spec="features">
            <?php foreach (trim_features((int)$car['tier'], $car['extra']) as $f): ?><li><?= e($f) ?></li><?php endforeach ?>
          </ul>
          <p class="mt-3 mb-0"><?= e($car['description']) ?></p>
        </div>
        <div class="panel mt-4">
          <h2 class="h3">Почему такая таможня</h2>
          <p class="mb-2">Для физлиц пошлина зависит от возраста машины и объёма двигателя: этой машине <?= e($r['age']) ?>.</p>
          <p class="mb-0">Утильсбор: при мощности до 160 л. с. действует льготная ставка, выше — полная, и она может стоить больше самой машины. Поэтому комплектации с одинаковым кузовом так сильно различаются в цене. <a href="how.php#customs">Подробнее о расчёте</a></p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php page_footer(['assets/js/car3d.js']);
