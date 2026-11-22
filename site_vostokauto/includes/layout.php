<?php
declare(strict_types=1);

const NAV = [
    'catalog' => ['catalog.php', 'Каталог'],
    'calculator' => ['calculator.php', 'Калькулятор'],
    'how' => ['how.php', 'Как мы везём'],
    'track' => ['track.php', 'Где моя машина'],
    'contacts' => ['contacts.php', 'Контакты'],
];

/**
 * Начало страницы. У каждой страницы свои title, description и keywords (семантическое ядро).
 * $o: title, description, keywords, active, three (подключить 3D), body_class
 */
function page_header(array $o): void
{
    $title = $o['title'] . ' — ' . SITE_NAME;
    $user = current_user();
    $city = current_city();
    $active = $o['active'] ?? '';
    ?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($o['description']) ?>">
<meta name="keywords" content="<?= e($o['keywords']) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($o['description']) ?>">
<meta property="og:type" content="website">
<meta name="theme-color" content="#0e2233">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/unbounded-cyrillic-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=1">
<?php if (!empty($o['three'])): ?>
<script type="importmap">{"imports": {"three": "./assets/vendor/three/three.module.min.js", "three/addons/": "./assets/vendor/three/"}}</script>
<?php endif ?>
</head>
<body class="<?= e($o['body_class'] ?? '') ?>">
<a class="skip-link" href="#main">Перейти к содержанию</a>
<header class="site-header">
  <nav class="navbar navbar-expand-xl" aria-label="Главное меню">
    <div class="container">
      <a class="brand" href="index.php" aria-label="ВостокАвто — на главную">
        <svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><path d="M4 30 L20 8 L36 30 Z" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/><circle cx="20" cy="30" r="4" fill="#f5b700"/></svg>
        <span>ВостокАвто</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Открыть меню">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto">
          <?php foreach (NAV as $key => [$href, $label]): ?>
            <li class="nav-item"><a class="nav-link<?= $key === $active ? ' active' : '' ?>" href="<?= $href ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
          <?php endforeach ?>
        </ul>
        <form class="city-form" action="set_city.php" method="post">
          <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
          <label for="hdrCity">Ваш город</label>
          <select id="hdrCity" name="city" class="form-select form-select-sm" data-autosubmit>
            <?php foreach (array_keys(cities()) as $c): ?>
              <option<?= $c === $city ? ' selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach ?>
          </select>
          <noscript><button class="btn btn-sm btn-outline-light">Выбрать</button></noscript>
        </form>
        <div class="account-links">
          <?php if ($user): ?>
            <?php if ($user['role'] === 'admin'): ?><a href="admin.php">Управление</a><?php endif ?>
            <a href="account.php">Кабинет</a>
            <a href="logout.php">Выйти</a>
          <?php else: ?>
            <a href="login.php">Войти</a>
            <a class="btn btn-sm btn-crane" href="register.php">Регистрация</a>
          <?php endif ?>
        </div>
      </div>
    </div>
  </nav>
</header>
<main id="main">
<?php foreach (take_flashes() as $f): ?>
  <div class="container"><div class="alert alert-<?= $f['type'] === 'error' ? 'danger' : ($f['type'] === 'success' ? 'success' : 'info') ?> mt-3" role="status"><?= e($f['message']) ?></div></div>
<?php endforeach ?>
<?php
}

function page_footer(array $scripts = []): void
{
    $r = rates();
    ?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5">
        <a class="brand brand-footer" href="index.php">ВостокАвто</a>
        <p>Подбор и доставка автомобилей из Японии, Южной Кореи и Китая. Работаем из Красноярска, везём по всей России.</p>
        <p class="small">Курсы валют: <?= e($r['source']) ?> на <?= e($r['date']) ?>. Расчёты на сайте — предварительные: итог зависит от точной даты выпуска, курса на день оформления и решения таможни.</p>
      </div>
      <div class="col-sm-6 col-md-3">
        <h2 class="footer-title">Разделы</h2>
        <ul class="footer-links">
          <?php foreach (NAV as [$href, $label]): ?><li><a href="<?= $href ?>"><?= $label ?></a></li><?php endforeach ?>
          <li><a href="order.php">Оставить заявку</a></li>
        </ul>
      </div>
      <div class="col-sm-6 col-md-4">
        <h2 class="footer-title">Связаться</h2>
        <p><a href="tel:<?= preg_replace('/[^+0-9]/', '', SITE_PHONE) ?>"><?= SITE_PHONE ?></a><br>
           <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a><br>
           <?= e(SITE_ADDRESS) ?><br>Пн–Сб 9:00–19:00</p>
      </div>
    </div>
    <p class="copyright">© <?= date('Y') ?> ВостокАвто. Компания и адрес вымышлены: сайт сделан как курсовая работа.</p>
  </div>
</footer>
<script src="assets/vendor/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/app.js?v=1" defer></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e($s) ?>?v=1" <?= str_contains($s, 'car3d') ? 'type="module"' : 'defer' ?>></script>
<?php endforeach ?>
</body>
</html>
<?php
}

/** Строка с ценой «под ключ» в виде полосы структуры расходов. */
function cost_bar(array $groups, float $total): string
{
    $html = '<div class="cost-bar" data-out="bar" role="img" aria-label="Структура расходов">';
    foreach ($groups as $g => $v) {
        $pct = round($v / $total * 100, 1);
        $html .= '<span class="seg seg-' . $g . '" style="width:' . $pct . '%" title="' . e(GROUP_LABELS[$g]) . ': ' . e(rub($v)) . '"></span>';
    }
    return $html . '</div>';
}

/** Плитка машины в каталоге. */
function car_tile(array $car, array $favIds, string $city): string
{
    $ci = country_info($car['country']);
    $fav = in_array((int)$car['id'], $favIds, true);
    $heart = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.2 4.3 2.4.7-1.2 2.2-2.4 4.3-2.4 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
    ob_start(); ?>
    <article class="car-tile">
      <div class="d-flex justify-content-between align-items-start">
        <span class="origin"><?= e($ci['in']) ?></span>
        <button class="fav-btn" type="button" data-car="<?= (int)$car['id'] ?>" aria-pressed="<?= $fav ? 'true' : 'false' ?>"
                aria-label="<?= $fav ? 'Убрать из избранного' : 'Добавить в избранное' ?>"><?= $heart ?></button>
      </div>
      <?= car_svg($car['body'], $car['color']) ?>
      <h3><a href="car.php?id=<?= (int)$car['id'] ?>"><?= e(car_title($car)) ?></a></h3>
      <p class="specs"><?= (int)$car['year'] ?> год, <?= num($car['engine_cc'] / 1000, 1) ?> л, <?= (int)$car['power_hp'] ?> л. с., <?= e($car['fuel']) ?>, пробег <?= num($car['mileage_km']) ?> км</p>
      <div class="price-row">
        <div class="total"><?= !empty($car['trims_count']) && $car['trims_count'] > 1 ? '<small class="from">от</small>' : '' ?><?= rub($car['total']) ?><small>под ключ, <?= e($city) ?><?= !empty($car['trims_count']) && $car['trims_count'] > 1 ? ', ' . $car['trims_count'] . ' ' . plural($car['trims_count'], 'комплектация', 'комплектации', 'комплектаций') : '' ?></small></div>
        <?php if (!$car['util_preferential']): ?><span class="badge-util full" title="Мощность больше 160 л. с.: утильсбор по полной ставке">полный утиль</span><?php endif ?>
      </div>
    </article>
    <?php return (string)ob_get_clean();
}

/** Сцена 3D: пока модель грузится (или нет WebGL) видна SVG-картинка. */
function car_stage(array $car, string $id, string $hint = 'Потяните, чтобы повернуть машину'): string
{
    $profile = car_profiles()[$car['body']];
    $m = car_model($car);
    return '<div class="stage" id="' . e($id) . '" data-car3d data-model="' . e($m['path']) . '" data-tier="' . (int)($car['tier'] ?? 1) . '" data-color="' . e($car['color'])
        . '" data-profile=\'' . e(json_encode($profile)) . '\'><div class="stage-fallback">' . car_svg($car['body'], $car['color']) . '</div>'
        . '<p class="stage-hint">' . e($hint) . '</p></div>';
}

/** Подпись автора 3D-модели - требование лицензии CC BY. */
function model_credit(array $car, bool $showDemoNote = true): string
{
    $m = car_model($car);
    $note = ($m['demo'] && $showDemoNote) ? 'Демонстрационная 3D-модель: внешний вид отличается от ' . e(car_title($car)) . '. ' : '';
    $link = $m['demo'] ? ' <a href="' . DEMO_MODEL_URL . '" target="_blank" rel="noopener">Подробнее</a>' : '';
    return '<p class="model-credit">' . $note . e($m['credit']) . $link . '</p>';
}

/** Кнопки выбора цвета для 3D-модели. */
function car_swatches(array $car, string $stageId): string
{
    $colors = [$car['color'] => $car['color_name'], '#f1f2f4' => 'белый', '#121417' => 'чёрный', '#b9bec4' => 'серебристый',
               '#2b4f6e' => 'синий', '#8a2f3b' => 'бордовый'];
    $html = '<div class="swatches" data-swatches-for="' . e($stageId) . '" data-label="' . e($stageId) . '-color" role="group" aria-label="Цвет кузова">';
    $first = true;
    foreach ($colors as $hex => $name) {
        $html .= '<button type="button" class="swatch" style="background:' . e($hex) . '" data-color="' . e($hex) . '" title="' . e($name)
            . '" aria-label="' . e($name) . '" aria-pressed="' . ($first ? 'true' : 'false') . '"></button>';
        $first = false;
    }
    return $html . '</div>';
}

/** Строки таблицы расходов (сервер рисует сразу, JavaScript обновляет при изменениях). */
function breakdown_rows(array $r): string
{
    $html = '';
    $last = null;
    foreach ($r['lines'] as $l) {
        if ($l['group'] !== $last) {
            $html .= '<tr><th colspan="2">' . e(GROUP_LABELS[$l['group']]) . ' — ' . rub($r['groups'][$l['group']]) . '</th></tr>';
            $last = $l['group'];
        }
        $html .= '<tr><td>' . e($l['label']) . '<span class="note">' . e($l['note']) . '</span></td><td>' . rub($l['rub']) . '</td></tr>';
    }
    return $html;
}

function cost_legend(): string
{
    $html = '<ul class="legend">';
    foreach (GROUP_LABELS as $g => $label) $html .= '<li class="l-' . $g . '">' . e($label) . '</li>';
    return $html . '</ul>';
}

function city_options(string $selected, bool $custom = false): string
{
    $html = '';
    foreach (array_keys(cities()) as $c) {
        $html .= '<option' . ($c === $selected ? ' selected' : '') . '>' . e($c) . '</option>';
    }
    if ($custom) $html .= '<option value="__custom"' . ($selected === '__custom' ? ' selected' : '') . '>Другой город — укажу расстояние</option>';
    return $html;
}

/** Этапы заказа: пройденные, текущий и будущие. */
function order_timeline(array $order): string
{
    $st = db()->prepare('SELECT status, note, created_at FROM order_history WHERE order_id = ? ORDER BY id');
    $st->execute([$order['id']]);
    $hist = [];
    foreach ($st->fetchAll() as $h) $hist[$h['status']] = $h;
    $keys = array_keys(ORDER_STATUSES);
    $cur = array_search($order['status'], $keys, true);
    $html = '<ol class="timeline">';
    foreach ($keys as $i => $k) {
        $cls = $i < $cur ? 'done' : ($i === $cur ? 'current' : '');
        $meta = isset($hist[$k]) ? '<small>' . e(date('d.m.Y H:i', strtotime($hist[$k]['created_at']))) . ($hist[$k]['note'] ? ' — ' . e($hist[$k]['note']) : '') . '</small>' : '';
        $html .= '<li class="' . $cls . '"' . ($i === $cur ? ' aria-current="step"' : '') . '>' . e(ORDER_STATUSES[$k]) . $meta . '</li>';
    }
    return $html . '</ol>';
}
