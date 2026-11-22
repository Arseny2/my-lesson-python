<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('action') === 'delete_calc') {
        db()->prepare('DELETE FROM calculations WHERE id = ? AND user_id = ?')->execute([(int)post('id'), $user['id']]);
        flash('info', 'Расчёт удалён.');
        redirect('account.php#calcs');
    }
}

$st = db()->prepare('SELECT * FROM calculations WHERE user_id = ? ORDER BY id DESC');
$st->execute([$user['id']]);
$calcs = $st->fetchAll();
$st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$st->execute([$user['id']]);
$orders = $st->fetchAll();
$favIds = favorite_ids($user);
$city = current_city();
$favCars = array_values(array_filter(list_cars([], $city), fn($c) => in_array((int)$c['id'], $favIds, true)));

page_header([
    'title' => 'Личный кабинет',
    'description' => 'Сохранённые расчёты, избранные автомобили и статус заказов в личном кабинете ВостокАвто.',
    'keywords' => 'личный кабинет, мои расчёты, мои заказы',
]);
?>
<section class="section-tight">
  <div class="container">
    <h1 class="mb-1">Здравствуйте, <?= e($user['name']) ?></h1>
    <p class="lead-text"><?= e($user['email']) ?>, <?= e($user['phone']) ?></p>

    <ul class="nav nav-tabs mt-4" role="tablist">
      <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#calcs" type="button" role="tab">Расчёты (<?= count($calcs) ?>)</button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#favs" type="button" role="tab">Избранное (<?= count($favCars) ?>)</button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">Заказы (<?= count($orders) ?>)</button></li>
    </ul>
    <div class="tab-content pt-4">
      <div class="tab-pane fade show active" id="calcs" role="tabpanel">
        <?php if (!$calcs): ?>
          <div class="empty"><h2 class="h3">Сохранённых расчётов пока нет</h2>
            <p class="mx-auto">Откройте машину в каталоге или калькулятор и нажмите «Сохранить расчёт» — курс зафиксируется на 24 часа.</p>
            <a class="btn btn-crane" href="catalog.php">Открыть каталог</a></div>
        <?php endif ?>
        <div class="row g-4">
          <?php foreach ($calcs as $c): $r = json_decode($c['result'], true); ?>
            <div class="col-lg-6">
              <div class="panel h-100">
                <div class="d-flex justify-content-between gap-2">
                  <h2 class="h3 mb-1"><?= e($c['title']) ?></h2>
                  <form method="post" action="account.php" onsubmit="return confirm('Удалить расчёт?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete_calc"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm btn-link text-danger p-0" type="submit">Удалить</button>
                  </form>
                </div>
                <p class="small mb-2" style="color:var(--steel)">Сохранён <?= e(date('d.m.Y H:i', strtotime($c['created_at']))) ?>, курс <?= e($r['rates']['source']) ?> на <?= e($r['rates']['date']) ?></p>
                <p class="ticket-total my-2"><?= rub((float)$c['total_rub']) ?></p>
                <p class="mb-2"><span class="lock-timer" data-lock-until="<?= e($c['locked_until']) ?>">курс зафиксирован</span></p>
                <?= cost_bar($r['groups'], $r['total']) ?>
                <details>
                  <summary>Все расходы</summary>
                  <table class="breakdown"><tbody><?= breakdown_rows($r) ?></tbody></table>
                </details>
                <?php if ($c['car_id']): ?><a class="btn btn-sm btn-line mt-3" href="order.php?car=<?= (int)$c['car_id'] ?>">Заказать эту машину</a><?php endif ?>
              </div>
            </div>
          <?php endforeach ?>
        </div>
      </div>

      <div class="tab-pane fade" id="favs" role="tabpanel">
        <?php if ($favCars): ?>
          <div class="car-grid"><?php foreach ($favCars as $car) echo car_tile($car, $favIds, $city); ?></div>
        <?php else: ?>
          <div class="empty"><h2 class="h3">В избранном пусто</h2><p class="mx-auto">Нажмите на сердечко у машины в каталоге, чтобы вернуться к ней позже.</p><a class="btn btn-crane" href="catalog.php">Открыть каталог</a></div>
        <?php endif ?>
      </div>

      <div class="tab-pane fade" id="orders" role="tabpanel">
        <?php if (!$orders): ?>
          <div class="empty"><h2 class="h3">Заказов пока нет</h2><p class="mx-auto">Оставьте заявку на подбор — её статус появится здесь.</p><a class="btn btn-crane" href="order.php">Оставить заявку</a></div>
        <?php endif ?>
        <div class="row g-4">
          <?php foreach ($orders as $o): $car = $o['car_id'] ? find_car((int)$o['car_id']) : null; ?>
            <div class="col-lg-6"><div class="panel h-100">
              <h2 class="h3 mb-1">Заявка <?= e($o['number']) ?></h2>
              <p class="small" style="color:var(--steel)"><?= $car ? e(car_title($car) . ' ' . $car['year']) . ', ' : '' ?>в <?= e($o['city']) ?>, от <?= e(date('d.m.Y', strtotime($o['created_at']))) ?></p>
              <?= order_timeline($o) ?>
            </div></div>
          <?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php page_footer();
