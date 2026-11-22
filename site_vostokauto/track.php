<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$number = mb_strtoupper(get_param('number'));
$phone4 = preg_replace('/\D/', '', get_param('phone4'));
$order = null;
$error = '';
if ($number !== '') {
    $st = db()->prepare('SELECT * FROM orders WHERE number = ?');
    $st->execute([$number]);
    $o = $st->fetch();
    // для защиты чужих данных просим ещё последние 4 цифры телефона
    $own = $o && (current_user() && (int)$o['user_id'] === (int)current_user()['id']);
    $fresh = $o && (($_SESSION['last_order']['number'] ?? '') === $o['number']);
    if ($o && ($own || $fresh || ($phone4 !== '' && str_ends_with(preg_replace('/\D/', '', $o['phone']), $phone4) && strlen($phone4) === 4))) {
        $order = $o;
    } elseif ($o && $phone4 === '') {
        $error = 'Введите последние 4 цифры телефона из заявки.';
    } else {
        $error = 'Заявка не найдена. Проверьте номер (например, VA-2611-0001) и цифры телефона.';
    }
}

page_header([
    'title' => 'Где моя машина — статус заказа',
    'description' => 'Узнайте, где сейчас ваш автомобиль: подбор, покупка, море, таможня во Владивостоке или доставка в ваш город. Введите номер заявки.',
    'keywords' => 'отследить авто из Японии, статус доставки авто, где моя машина, отслеживание заказа авто',
    'active' => 'track',
]);
?>
<section class="section-tight">
  <div class="container" style="max-width: 760px">
    <h1>Где моя машина</h1>
    <p class="lead-text">Номер заявки пришёл в сообщении после оформления и указан в договоре.</p>
    <form class="panel row g-3 align-items-end" method="get" action="track.php">
      <div class="col-sm-6">
        <label class="form-label" for="tNumber">Номер заявки</label>
        <input class="form-control" id="tNumber" name="number" value="<?= e($number) ?>" placeholder="VA-2611-0001" required>
      </div>
      <div class="col-sm-3">
        <label class="form-label" for="tPhone">4 цифры телефона</label>
        <input class="form-control" id="tPhone" name="phone4" inputmode="numeric" maxlength="4" value="<?= e($phone4) ?>">
      </div>
      <div class="col-sm-3"><button class="btn btn-sea w-100" type="submit">Найти</button></div>
      <?php if ($error): ?><div class="col-12"><p class="mb-0 text-danger" role="alert"><?= e($error) ?></p></div><?php endif ?>
    </form>

    <?php if ($order): $car = $order['car_id'] ? find_car((int)$order['car_id']) : null; ?>
      <div class="panel mt-4">
        <div class="d-flex flex-wrap justify-content-between gap-2">
          <h2 class="h3 mb-1">Заявка <?= e($order['number']) ?></h2>
          <span class="small" style="color:var(--steel)">обновлено <?= e(date('d.m.Y H:i', strtotime($order['updated_at']))) ?></span>
        </div>
        <p><?= $car ? e(car_title($car) . ' ' . $car['year']) . ', ' : '' ?>получение: <?= e($order['city']) ?></p>
        <?= order_timeline($order) ?>
      </div>
    <?php endif ?>
  </div>
</section>
<?php page_footer();
