<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$city = current_city();
$f = [
    'country' => get_param('country'), 'body' => get_param('body'), 'fuel' => get_param('fuel'),
    'year_from' => get_param('year_from'), 'max_total' => get_param('max_total'), 'q' => mb_substr(get_param('q'), 0, 40),
    'sort' => get_param('sort', 'price'),
];
$cars = list_cars($f, $city);
$favIds = favorite_ids(current_user());
$sel = fn(string $k, string $v): string => $f[$k] === $v ? ' selected' : '';

page_header([
    'title' => 'Каталог автомобилей из Японии, Кореи и Китая с ценой под ключ',
    'description' => 'Каталог машин с японских и корейских аукционов и от китайских дилеров. Фильтры по стране, кузову, году и бюджету, цена под ключ до вашего города.',
    'keywords' => 'каталог авто из Японии, японские аукционы, авто из Кореи цены, китайские автомобили купить, авто под ключ цена',
    'active' => 'catalog',
]);
?>
<section class="section-tight">
  <div class="container">
    <h1 class="mb-2">Каталог</h1>
    <p class="lead-text">Цены под ключ — для города <?= e($city) ?>: машина, доставка, таможня, утильсбор и наши услуги.</p>

    <form class="filters mb-4" method="get" action="catalog.php" role="search" aria-label="Фильтры каталога">
     <div class="row g-3 align-items-end">
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fCountry">Страна</label>
        <select class="form-select" id="fCountry" name="country" data-autosubmit>
          <option value="">Все страны</option>
          <option value="JP"<?= $sel('country', 'JP') ?>>Япония</option>
          <option value="KR"<?= $sel('country', 'KR') ?>>Южная Корея</option>
          <option value="CN"<?= $sel('country', 'CN') ?>>Китай</option>
        </select>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fBody">Кузов</label>
        <select class="form-select" id="fBody" name="body" data-autosubmit>
          <option value="">Любой</option>
          <?php foreach (BODY_LABELS as $k => $label): ?><option value="<?= $k ?>"<?= $sel('body', $k) ?>><?= e($label) ?></option><?php endforeach ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fFuel">Двигатель</label>
        <select class="form-select" id="fFuel" name="fuel" data-autosubmit>
          <option value="">Любой</option>
          <?php foreach (['бензин', 'гибрид', 'дизель'] as $fu): ?><option<?= $sel('fuel', $fu) ?>><?= $fu ?></option><?php endforeach ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fYear">Год от</label>
        <select class="form-select" id="fYear" name="year_from" data-autosubmit>
          <option value="">Любой</option>
          <?php for ($y = (int)date('Y'); $y >= 2018; $y--): ?><option<?= $sel('year_from', (string)$y) ?>><?= $y ?></option><?php endfor ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fMax">Бюджет под ключ до</label>
        <select class="form-select" id="fMax" name="max_total" data-autosubmit>
          <option value="">Любой</option>
          <?php foreach ([2000000, 2500000, 3000000, 4000000, 5000000] as $m): ?><option value="<?= $m ?>"<?= $sel('max_total', (string)$m) ?>><?= rub($m) ?></option><?php endforeach ?>
        </select>
      </div>
      <div class="col-6 col-md-4 col-lg-2">
        <label class="form-label" for="fSort">Сортировка</label>
        <select class="form-select" id="fSort" name="sort" data-autosubmit>
          <option value="price"<?= $sel('sort', 'price') ?>>Дешевле</option>
          <option value="price_desc"<?= $sel('sort', 'price_desc') ?>>Дороже</option>
          <option value="year"<?= $sel('sort', 'year') ?>>Новее</option>
          <option value="mileage"<?= $sel('sort', 'mileage') ?>>Меньше пробег</option>
        </select>
      </div>
      <div class="col-md-8 col-lg-6">
        <label class="form-label" for="fQ">Марка или модель</label>
        <input class="form-control" id="fQ" name="q" value="<?= e($f['q']) ?>" placeholder="Например, Toyota или Palisade">
      </div>
      <div class="col-md-4 col-lg-3 d-flex gap-2">
        <button class="btn btn-sea flex-grow-1" type="submit">Показать</button>
        <a class="btn btn-line" href="catalog.php">Сбросить</a>
      </div>
     </div>
    </form>

    <p class="mb-3" aria-live="polite"><?= count($cars) ?> <?= plural(count($cars), 'машина', 'машины', 'машин') ?></p>
    <?php if ($cars): ?>
      <div class="car-grid">
        <?php foreach ($cars as $car) echo car_tile($car, $favIds, $city); ?>
      </div>
    <?php else: ?>
      <div class="empty">
        <h2 class="h3">По этим условиям машин нет</h2>
        <p class="mx-auto">Уберите часть фильтров или оставьте заявку — подберём машину на аукционах под ваш бюджет.</p>
        <a class="btn btn-line me-2" href="catalog.php">Сбросить фильтры</a>
        <a class="btn btn-crane" href="order.php">Оставить заявку на подбор</a>
      </div>
    <?php endif ?>
  </div>
</section>
<?php page_footer();
