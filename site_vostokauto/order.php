<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$user = current_user();
$car = find_car((int)get_param('car', $_POST['car_id'] ?? '0'));
$trim = $car ? find_trim((int)$car['id'], (int)get_param('trim_id', $_POST['trim_id'] ?? '0')) : null;
if ($car && $trim) $car = car_with_trim($car, $trim);
$errors = [];
$v = ['name' => $user['name'] ?? '', 'phone' => $user['phone'] ?? '', 'email' => $user['email'] ?? '',
      'city' => current_city(), 'budget' => '', 'comment' => $car ? 'Интересует ' . car_title($car) . ' ' . $car['year'] . ($trim ? ', комплектация ' . $trim['name'] : '') : ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (array_keys($v) as $k) $v[$k] = post($k);
    if (mb_strlen($v['name']) < 2) $errors['name'] = 'Как к вам обращаться?';
    if (!preg_match('/^\+?[0-9 ()\-]{10,20}$/', $v['phone'])) $errors['phone'] = 'Телефон в формате +7 900 000-00-00';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Проверьте адрес почты';
    if (!array_key_exists($v['city'], cities())) $errors['city'] = 'Выберите город';
    if (empty($_POST['consent'])) $errors['consent'] = 'Нужно согласие на обработку данных';
    if (mb_strlen($v['comment']) > 1000) $errors['comment'] = 'Не больше 1000 символов';

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO orders(number, user_id, car_id, trim_id, name, phone, email, city, budget, comment) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute(['tmp-' . bin2hex(random_bytes(4)), $user['id'] ?? null, $car['id'] ?? null, $trim['id'] ?? null, $v['name'], $v['phone'], $v['email'],
                       $v['city'], (int)preg_replace('/\D/', '', $v['budget']), $v['comment']]);
        $id = (int)$pdo->lastInsertId();
        $number = 'VA-' . date('ym') . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE orders SET number = ? WHERE id = ?')->execute([$number, $id]);
        $pdo->prepare("INSERT INTO order_history(order_id, status, note) VALUES (?, 'new', 'Заявка с сайта')")->execute([$id]);
        $pdo->commit();
        $_SESSION['last_order'] = ['number' => $number, 'phone' => $v['phone']];
        redirect('order.php?done=1');
    }
}
$done = get_param('done') === '1' ? ($_SESSION['last_order'] ?? null) : null;
$err = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
$fb = fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback">' . e($errors[$k]) . '</div>' : '';

page_header([
    'title' => 'Заявка на подбор и покупку автомобиля',
    'description' => 'Оставьте заявку на подбор автомобиля из Японии, Южной Кореи или Китая. Менеджер свяжется в течение часа и пришлёт варианты с расчётом под ключ.',
    'keywords' => 'заказать авто из Японии, подбор авто на аукционе, заявка на авто из Кореи, привезти машину из Китая',
    'active' => '',
]);
?>
<section class="section-tight">
  <div class="container" style="max-width: 760px">
    <?php if ($done): ?>
      <div class="panel">
        <h1 class="h2">Заявка принята</h1>
        <p>Номер заявки: <strong class="display" style="font-size:1.3rem"><?= e($done['number']) ?></strong></p>
        <p>Менеджер позвонит в течение часа в рабочее время. Следить за статусом можно на странице «Где моя машина» по номеру заявки и телефону<?= current_user() ? ' или в личном кабинете' : '' ?>.</p>
        <a class="btn btn-sea" href="track.php?number=<?= urlencode($done['number']) ?>">Открыть статус заявки</a>
        <a class="btn btn-line ms-2" href="catalog.php">Вернуться в каталог</a>
      </div>
    <?php else: ?>
      <h1>Заявка на подбор</h1>
      <p class="lead-text">Расскажите, какую машину ищете. Перезвоним в течение часа и пришлём варианты с ценой под ключ.</p>
      <?php if ($car): ?>
        <div class="panel d-flex align-items-center gap-3 mb-3">
          <div style="width:140px;flex:none"><?= car_svg($car['body'], $car['color']) ?></div>
          <div><strong><?= e(car_title($car)) ?> <?= (int)$car['year'] ?></strong><br><span class="small" style="color:var(--steel)"><?= e($car['trim']) ?>, <?= e(country_info($car['country'])['name']) ?></span></div>
        </div>
      <?php endif ?>
      <form class="panel row g-3 needs-validation" method="post" action="order.php<?= $car ? '?car=' . (int)$car['id'] . ($trim ? '&amp;trim_id=' . (int)$trim['id'] : '') : '' ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="car_id" value="<?= (int)($car['id'] ?? 0) ?>">
        <input type="hidden" name="trim_id" value="<?= (int)($trim['id'] ?? 0) ?>">
        <div class="col-sm-6">
          <label class="form-label" for="oName">Имя</label>
          <input class="form-control<?= $err('name') ?>" id="oName" name="name" value="<?= e($v['name']) ?>" required minlength="2" autocomplete="name"><?= $fb('name') ?: '<div class="invalid-feedback">Как к вам обращаться?</div>' ?>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="oPhone">Телефон</label>
          <input class="form-control<?= $err('phone') ?>" id="oPhone" name="phone" type="tel" value="<?= e($v['phone']) ?>" required pattern="\+?[0-9 ()\-]{10,20}" autocomplete="tel" placeholder="+7 900 000-00-00"><?= $fb('phone') ?: '<div class="invalid-feedback">Телефон в формате +7 900 000-00-00</div>' ?>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="oEmail">Почта <span class="small" style="color:var(--steel)">— необязательно</span></label>
          <input class="form-control<?= $err('email') ?>" id="oEmail" name="email" type="email" value="<?= e($v['email']) ?>" autocomplete="email"><?= $fb('email') ?>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="oCity">Город получения</label>
          <select class="form-select<?= $err('city') ?>" id="oCity" name="city"><?= city_options($v['city']) ?></select>
        </div>
        <div class="col-12">
          <label class="form-label" for="oBudget">Бюджет под ключ, ₽ <span class="small" style="color:var(--steel)">— необязательно</span></label>
          <input class="form-control" id="oBudget" name="budget" inputmode="numeric" value="<?= e($v['budget']) ?>" placeholder="Например, 2 500 000">
        </div>
        <div class="col-12">
          <label class="form-label" for="oComment">Какую машину ищете</label>
          <textarea class="form-control<?= $err('comment') ?>" id="oComment" name="comment" rows="4" maxlength="1000" placeholder="Марка, год, пробег, цвет, что важно"><?= e($v['comment']) ?></textarea><?= $fb('comment') ?>
        </div>
        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input<?= $err('consent') ?>" type="checkbox" id="oConsent" name="consent" value="1" required>
            <label class="form-check-label" for="oConsent">Согласен на обработку персональных данных для связи по заявке</label>
            <?= $fb('consent') ?: '<div class="invalid-feedback">Нужно согласие на обработку данных</div>' ?>
          </div>
        </div>
        <div class="col-12"><button class="btn btn-crane" type="submit">Отправить заявку</button></div>
      </form>
    <?php endif ?>
  </div>
</section>
<?php page_footer();
