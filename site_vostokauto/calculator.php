<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

// значения по умолчанию - популярный вариант: японский гибрид 3-5 лет
$defaults = ['country' => 'JP', 'price' => '2500000', 'year' => (string)((int)date('Y') - 3), 'engine_cc' => '1500',
             'power_hp' => '130', 'city' => current_city(), 'delivery' => 'truck', 'custom_km' => '', 'custom_city' => ''];
$v = [];
foreach ($defaults as $k => $d) $v[$k] = get_param($k, $d);
[$in, $errors] = calc_input($v);
$r = $errors ? null : calculate($in);
if (!$errors && $in['city'] !== '__custom') remember_city($in['city']);
$sel = fn(string $k, string $val): string => $v[$k] === $val ? ' selected' : '';
$err = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
$fb = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback">' . e($errors[$k]) . '</div>' : '';

page_header([
    'title' => 'Калькулятор растаможки и доставки авто из Японии, Кореи и Китая',
    'description' => 'Посчитайте стоимость автомобиля под ключ: цена в стране покупки, фрахт, таможенная пошлина, утильсбор, СБКТС и доставка до вашего города. Курс ЦБ на сегодня.',
    'keywords' => 'калькулятор растаможки авто, расчёт утильсбора, таможенная пошлина на авто, растаможка авто из Японии калькулятор, доставка авто из Владивостока',
    'active' => 'calculator',
]);
?>
<section class="section-tight">
  <div class="container">
    <h1 class="mb-2">Калькулятор под ключ</h1>
    <p class="lead-text">Для машины, которую вы нашли сами: на аукционе, у дилера или в объявлении. Цена меняется сразу при вводе.</p>
    <div class="row g-4">
      <div class="col-lg-5">
        <form class="panel row g-3" id="calcForm" data-live-calc="calcResult" method="get" action="calculator.php" novalidate>
          <div class="col-12">
            <label class="form-label" for="kCountry">Где покупаем</label>
            <select class="form-select" id="kCountry" name="country">
              <option value="JP"<?= $sel('country', 'JP') ?>>Япония — цена в иенах</option>
              <option value="KR"<?= $sel('country', 'KR') ?>>Южная Корея — цена в вонах</option>
              <option value="CN"<?= $sel('country', 'CN') ?>>Китай — цена в юанях</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="kPrice">Цена автомобиля в валюте страны</label>
            <input class="form-control<?= $err('price') ?>" id="kPrice" name="price" inputmode="numeric" value="<?= e($v['price']) ?>" required>
            <?= $fb('price') ?>
            <div class="form-text">Ставка на аукционе или цена дилера, без доставки.</div>
          </div>
          <div class="col-sm-4">
            <label class="form-label" for="kYear">Год выпуска</label>
            <input class="form-control<?= $err('year') ?>" id="kYear" name="year" type="number" min="1995" max="<?= date('Y') ?>" value="<?= e($v['year']) ?>" required>
            <?= $fb('year') ?>
          </div>
          <div class="col-sm-4">
            <label class="form-label" for="kCc">Объём, см³</label>
            <input class="form-control<?= $err('engine_cc') ?>" id="kCc" name="engine_cc" type="number" min="600" max="8000" step="1" value="<?= e($v['engine_cc']) ?>" required>
            <?= $fb('engine_cc') ?>
          </div>
          <div class="col-sm-4">
            <label class="form-label" for="kHp">Мощность</label>
            <input class="form-control<?= $err('power_hp') ?>" id="kHp" name="power_hp" type="number" min="40" max="1000" value="<?= e($v['power_hp']) ?>" required aria-describedby="kHpHint">
            <?= $fb('power_hp') ?><div class="form-text" id="kHpHint">в л. с.</div>
          </div>
          <div class="col-12">
            <label class="form-label" for="kCity">Город получения</label>
            <select class="form-select<?= $err('city') ?>" id="kCity" name="city"><?= city_options($v['city'], true) ?></select>
          </div>
          <div class="col-12 row g-2 m-0 p-0" data-custom-city<?= $v['city'] === '__custom' ? '' : ' hidden' ?>>
            <div class="col-sm-7">
              <label class="form-label" for="kCustomCity">Название города</label>
              <input class="form-control" id="kCustomCity" name="custom_city" value="<?= e($v['custom_city']) ?>" maxlength="60">
            </div>
            <div class="col-sm-5">
              <label class="form-label" for="kKm">Км от Владивостока</label>
              <input class="form-control<?= $err('custom_km') ?>" id="kKm" name="custom_km" type="number" min="0" max="15000" value="<?= e($v['custom_km']) ?>">
              <?= $fb('custom_km') ?>
            </div>
          </div>
          <div class="col-12">
            <span class="form-label d-block">Доставка от Владивостока</span>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="delivery" id="kTruck" value="truck"<?= $v['delivery'] !== 'rail' ? ' checked' : '' ?>>
              <label class="form-check-label" for="kTruck">Автовоз</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="delivery" id="kRail" value="rail"<?= $v['delivery'] === 'rail' ? ' checked' : '' ?>>
              <label class="form-check-label" for="kRail">Железная дорога</label>
            </div>
          </div>
          <div class="col-12"><button class="btn btn-sea w-100" type="submit">Посчитать</button></div>
        </form>
      </div>

      <div class="col-lg-7">
        <div class="panel" id="calcResult">
          <?php if ($r): ?>
            <h2 class="h3 mb-0">Итого под ключ</h2>
            <p class="ticket-total" data-out="total" aria-live="polite"><?= rub($r['total']) ?></p>
            <p class="ticket-sub mb-1">в городе <span data-out="city"><?= e($in['city_label']) ?></span>, срок <span data-out="days"><?= $r['days_min'] ?>–<?= $r['days_max'] ?> дней</span>.
              Возраст для таможни: <span data-out="age"><?= e($r['age']) ?></span>.
              <span data-out="util" class="badge-util <?= $r['util_preferential'] ? 'ok' : 'full' ?>"><?= $r['util_preferential'] ? 'льготный утильсбор' : 'полный утильсбор' ?></span></p>
            <?= cost_bar($r['groups'], $r['total']) ?>
            <?= cost_legend() ?>
            <table class="breakdown mt-2">
              <tbody data-out="lines"><?= breakdown_rows($r) ?></tbody>
              <tfoot><tr><td>Итого под ключ</td><td data-out="total"><?= rub($r['total']) ?></td></tr></tfoot>
            </table>
            <p class="small mt-3" style="color:var(--steel)" data-out="rates">Курс: <?= e($r['rates']['source']) ?> на <?= e($r['rates']['date']) ?>. Тарифы на <?= e($r['as_of']) ?>.</p>
            <div class="d-flex flex-wrap gap-2">
              <button class="btn btn-crane" type="button" data-save-calc="calcForm" data-status="calcSaveStatus">Сохранить расчёт и зафиксировать курс</button>
              <a class="btn btn-line" href="order.php">Заказать подбор</a>
            </div>
            <p class="small mt-2 mb-0" id="calcSaveStatus" role="status"></p>
          <?php else: ?>
            <h2 class="h3">Проверьте данные</h2>
            <p>Исправьте поля, отмеченные красным, — расчёт появится сразу.</p>
          <?php endif ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php page_footer();
