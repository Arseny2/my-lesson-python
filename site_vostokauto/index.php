<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$city = current_city();
$hero = find_car(1);   // Honda Vezel - самая популярная машина для привоза
$heroCalc = calculate(car_calc_input($hero, $city));
$featured = list_cars(['featured' => 1], $city);
$favIds = favorite_ids(current_user());
$t = tariffs();

page_header([
    'title' => 'Авто из Японии, Кореи и Китая под ключ с доставкой по России',
    'description' => 'ВостокАвто привозит автомобили из Японии, Южной Кореи и Китая. Цена под ключ до вашего города: машина, таможня, утильсбор и доставка — сразу на сайте.',
    'keywords' => 'авто из Японии, авто из Кореи, авто из Китая, растаможка авто, расчёт под ключ, доставка авто Красноярск, утильсбор калькулятор',
    'active' => '',
    'three' => true,
]);
?>
<section class="hero">
  <div class="container">
    <div class="row g-3 align-items-end hero-head">
      <div class="col-lg-8"><h1>Машины из Японии, Кореи и Китая с ценой до вашего города</h1></div>
      <div class="col-lg-4"><p class="lead-text mb-lg-2">Покупаем на аукционах и у дилеров, растаможиваем во Владивостоке и привозим в ваш город. Цена под ключ — сразу, со всеми сборами.</p></div>
    </div>
    <div class="row g-4 align-items-center">
      <div class="col-lg-7 order-lg-1">
        <?= car_stage($hero, 'hero3d') ?>
        <div class="d-flex align-items-center gap-3 mb-3">
          <span class="small" style="color:#8ea3b3">Цвет кузова</span>
          <?= car_swatches($hero, 'hero3d') ?>
        </div>
        <?= model_credit($hero) ?>
      </div>
      <div class="col-lg-5 order-lg-2">
        <div class="ticket" id="heroTicket">
        <form data-live-calc="heroTicket" data-no-submit action="index.php" method="get">
          <input type="hidden" name="car_id" value="<?= (int)$hero['id'] ?>">
          <input type="hidden" name="delivery" value="truck">
          <p class="ticket-car"><?= e(car_title($hero)) ?> <?= (int)$hero['year'] ?>, <?= e($hero['trim']) ?></p>
          <p class="ticket-meta mb-0">Аукцион в Японии, <?= num($hero['price_local']) ?> ¥, <span id="hero3d-color"><?= e($hero['color_name']) ?></span></p>
          <p class="ticket-total" data-out="total" aria-live="polite"><?= rub($heroCalc['total']) ?></p>
          <p class="ticket-sub">под ключ в городе <span data-out="city"><?= e($city) ?></span>, срок <span data-out="days"><?= $heroCalc['days_min'] ?>–<?= $heroCalc['days_max'] ?> дней</span></p>
          <?= cost_bar($heroCalc['groups'], $heroCalc['total']) ?>
          <?= cost_legend() ?>
          <div class="row g-2 mt-3 align-items-end">
            <div class="col-sm-7">
              <label class="form-label small" for="heroCity">Посчитать для города</label>
              <select class="form-select" id="heroCity" name="city"><?= city_options($city) ?></select>
            </div>
            <div class="col-sm-5"><a class="btn btn-crane w-100" href="car.php?id=<?= (int)$hero['id'] ?>">Все расходы</a></div>
          </div>
        </form>
      </div>
      </div>
    </div>
    <div class="route" aria-label="Маршрут машины">
      <div class="route-point"><strong>Иокогама, Пусан, Далянь</strong><span>покупка и погрузка на судно</span></div>
      <div class="route-line" aria-hidden="true"></div>
      <div class="route-point"><strong>Владивосток</strong><span>порт, таможня, документы</span></div>
      <div class="route-line" aria-hidden="true"></div>
      <div class="route-point"><strong><?= e($city) ?></strong><span><?= num(cities()[$city]) ?> км автовозом</span></div>
    </div>
  </div>
</section>

<section>
  <div class="container">
    <h2>Как машина едет к вам</h2>
    <p class="lead-text mb-5">Весь путь — от 5 до 7 недель. Каждый этап виден в личном кабинете.</p>
    <ol class="journey">
      <li><h3>Заявка и бюджет</h3><p>Обсуждаем марку, год и сумму под ключ. Договор и предоплата за подбор.</p><span class="days">1–2 дня</span></li>
      <li><h3>Подбор и проверка</h3><p>Ищем на аукционах и у дилеров, присылаем аукционный лист, фото и перевод.</p><span class="days">5–14 дней</span></li>
      <li><h3>Покупка</h3><p>Выкупаем машину и оформляем экспортные документы в стране покупки.</p><span class="days">3–5 дней</span></li>
      <li><h3>Море</h3><p>Ролкер или контейнер до Владивостока. Фото погрузки — в кабинете.</p><span class="days">3–10 дней</span></li>
      <li><h3>Таможня</h3><p>Брокер подаёт декларацию, вы платите пошлину и утильсбор по квитанции.</p><span class="days">5–7 дней</span></li>
      <li><h3>Документы</h3><p>Получаем СБКТС и электронный ПТС — с ними машину ставят на учёт.</p><span class="days">3–5 дней</span></li>
      <li><h3>Доставка в ваш город</h3><p>Автовоз или железная дорога, страховка груза на весь путь.</p><span class="days">от 1 до 20 дней</span></li>
      <li><h3>Выдача</h3><p>Осмотр при вас, передача ключей и документов. Постановка на учёт — в ГИБДД.</p><span class="days">1 день</span></li>
    </ol>
  </div>
</section>

<section class="section-tight">
  <div class="container">
    <h2>Откуда везём</h2>
    <div class="countries">
      <?php foreach (['JP' => 'Аукционы USS, TAA, CAA: история и оценка состояния каждой машины. Правый руль, гибриды, компактные минивэны.',
                      'KR' => 'Левый руль и максимальные комплектации. Дилерские машины с прозрачной историей обслуживания.',
                      'CN' => 'Новые и почти новые машины китайских марок дешевле, чем у дилеров в России. Левый руль.'] as $code => $text):
          $ci = country_info($code); $ct = $t['countries'][$code]; ?>
        <div class="country">
          <h3><?= e($ci['name']) ?></h3>
          <p><?= e($text) ?></p>
          <dl>
            <dt>Порт отправки</dt><dd><?= e($ci['port']) ?></dd>
            <dt>Море до Владивостока</dt><dd><?= $ct['sea_days'] ?>–<?= $ct['sea_days'] + 5 ?> дней</dd>
            <dt>Фрахт</dt><dd>около <?= num($ct['freight_usd']) ?> $</dd>
          </dl>
        </div>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section>
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div><h2 class="mb-1">Сейчас на аукционах</h2><p class="mb-0" style="color:var(--steel)">Цены под ключ — для города <?= e($city) ?>. Поменять город можно в шапке сайта.</p></div>
      <a class="btn btn-line" href="catalog.php">Открыть весь каталог</a>
    </div>
    <div class="car-grid">
      <?php foreach ($featured as $car) echo car_tile($car, $favIds, $city); ?>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="container">
    <div class="panel d-md-flex justify-content-between align-items-center gap-4">
      <div>
        <h2 class="mb-2">Не нашли свою машину?</h2>
        <p class="mb-md-0">Напишите марку и бюджет — подберём варианты на аукционах за 2–3 дня и пришлём расчёт под ключ.</p>
      </div>
      <a class="btn btn-crane flex-shrink-0" href="order.php">Оставить заявку на подбор</a>
    </div>
  </div>
</section>
<?php page_footer(['assets/js/car3d.js']);
