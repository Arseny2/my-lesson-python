<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$car = find_car((int)get_param('id'));
if (!$car) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
if (get_param('city') !== '') remember_city(get_param('city'));   // форма без JavaScript
$city = current_city();
$delivery = get_param('delivery') === 'rail' ? 'rail' : 'truck';
$r = calculate(car_calc_input($car, $city, $delivery));
$ci = country_info($car['country']);
$user = current_user();
$isFav = in_array((int)$car['id'], favorite_ids($user), true);
$title = car_title($car) . ' ' . $car['year'];

page_header([
    'title' => $title . ' ' . $ci['in'] . ' — цена под ключ ' . rub($r['total']),
    'description' => "{$title}, {$car['trim']}: {$car['engine_cc']} см³, {$car['power_hp']} л. с., пробег {$car['mileage_km']} км. "
        . 'Цена под ключ до ' . $city . ' с таможней и доставкой, 3D-просмотр.',
    'keywords' => mb_strtolower("{$car['brand']} {$car['model']} {$ci['in']}, купить {$car['model']} под ключ, растаможка {$car['model']}, {$car['brand']} цена"),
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
        <p class="mb-0" style="color:#b8c7d2"><?= e($car['trim']) ?>, <?= e($car['color_name']) ?>, пробег <?= num($car['mileage_km']) ?> км</p>
      </div>
      <button class="btn btn-line-light fav-wide" type="button" data-car="<?= (int)$car['id'] ?>"
              aria-pressed="<?= $isFav ? 'true' : 'false' ?>"><?= $isFav ? 'В избранном' : 'В избранное' ?></button>
    </div>
    <?= car_stage($car, 'car3d') ?>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <span class="small" style="color:#8ea3b3">Цвет кузова: <span id="car3d-color"><?= e($car['color_name']) ?></span></span>
      <?= car_swatches($car, 'car3d') ?>
    </div>
    <?= model_credit($car) ?>
  </div>
</section>

<section class="section-tight">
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
          <p class="ticket-sub mb-1">в городе <span data-out="city"><?= e($city) ?></span>, срок <span data-out="days"><?= $r['days_min'] ?>–<?= $r['days_max'] ?> дней</span>.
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
            <a class="btn btn-crane" href="order.php?car=<?= (int)$car['id'] ?>">Хочу эту машину</a>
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
            <tr><th>Год выпуска</th><td><?= (int)$car['year'] ?></td></tr>
            <tr><th>Двигатель</th><td><?= num($car['engine_cc']) ?> см³, <?= e($car['fuel']) ?></td></tr>
            <tr><th>Мощность</th><td><?= (int)$car['power_hp'] ?> л. с.</td></tr>
            <tr><th>Привод</th><td><?= e($car['drive']) ?></td></tr>
            <tr><th>Кузов</th><td><?= e(BODY_LABELS[$car['body']]) ?></td></tr>
            <tr><th>Пробег</th><td><?= num($car['mileage_km']) ?> км</td></tr>
            <tr><th>Цена в стране покупки</th><td><?= num($car['price_local']) ?> <?= $ci['sign'] ?></td></tr>
          </table>
          <p class="mt-3 mb-0"><?= e($car['description']) ?></p>
        </div>
        <div class="panel mt-4">
          <h2 class="h3">Почему такая таможня</h2>
          <p class="mb-2">Для физлиц пошлина зависит от возраста машины и объёма двигателя. Машине <?= e($r['age']) ?>, объём <?= num($car['engine_cc']) ?> см³.</p>
          <p class="mb-0">Утильсбор: при мощности до 160 л. с. действует льготная ставка, выше — полная, и она может стоить больше самой машины. У этой машины <?= (int)$car['power_hp'] ?> л. с. <a href="how.php#customs">Подробнее о расчёте</a></p>
        </div>
      </div>
    </div>
  </div>
</section>
<?php page_footer(['assets/js/car3d.js']);
