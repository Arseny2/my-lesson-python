<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post('action');
    if ($action === 'status') {
        $status = post('status');
        $id = (int)post('order_id');
        if (isset(ORDER_STATUSES[$status])) {
            db()->prepare("UPDATE orders SET status = ?, updated_at = datetime('now','localtime') WHERE id = ?")->execute([$status, $id]);
            db()->prepare('INSERT INTO order_history(order_id, status, note) VALUES (?,?,?)')->execute([$id, $status, mb_substr(post('note'), 0, 200)]);
            flash('success', 'Статус заказа обновлён.');
        }
        redirect('admin.php#orders');
    }
    if ($action === 'tariffs') {
        $t = tariffs();
        $n = fn(string $k): float => max(0, (float)str_replace([' ', ','], ['', '.'], post($k, '0')));
        $t['as_of'] = post('as_of', $t['as_of']);
        $t['commission_rub'] = $n('commission_rub');
        foreach (['broker', 'svh', 'sbkts_epts'] as $k) $t['russia'][$k] = $n($k);
        foreach (['truck', 'rail'] as $m) { $t['delivery'][$m]['base'] = $n("{$m}_base"); $t['delivery'][$m]['per_km'] = $n("{$m}_per_km"); }
        foreach (['JP', 'KR', 'CN'] as $c) { $t['countries'][$c]['local_fees'] = $n("{$c}_local"); $t['countries'][$c]['freight_usd'] = $n("{$c}_freight"); }
        $t['util']['base'] = $n('util_base');
        $t['util']['pref_max_hp'] = (int)$n('util_max_hp');
        save_tariffs($t);
        flash('success', 'Тарифы сохранены. Все расчёты на сайте уже используют новые значения.');
        redirect('admin.php#tariffs');
    }
    if ($action === 'trim') {
        $path = post('model_path');
        if ($path !== '' && !preg_match('#^assets/models/[a-z0-9_\-]+\.glb$#i', $path)) {
            flash('error', 'Путь к модели — в формате assets/models/имя-файла.glb (латиница, цифры, дефис).');
        } else {
            db()->prepare('UPDATE car_trims SET price_local = ?, power_hp = ?, model_path = ?, model_credit = ? WHERE id = ?')
                ->execute([max(1, (int)preg_replace('/\D/', '', post('price_local'))), max(40, (int)post('power_hp')), $path,
                           mb_substr(post('model_credit'), 0, 300), (int)post('trim_id')]);
            flash('success', 'Комплектация обновлена.');
        }
        redirect('admin.php#trims');
    }
    if ($action === 'car') {
        $path = post('model_path');
        if ($path !== '' && !preg_match('#^assets/models/[a-z0-9_\-]+\.glb$#i', $path)) {
            flash('error', 'Путь к модели — в формате assets/models/имя-файла.glb (латиница, цифры, дефис).');
        } else {
            db()->prepare('UPDATE cars SET featured = ?, model_path = ?, model_credit = ? WHERE id = ?')
                ->execute([post('featured') === '1' ? 1 : 0, $path, mb_substr(post('model_credit'), 0, 300), (int)post('car_id')]);
            flash('success', 'Машина обновлена.' . ($path !== '' && !is_file(ROOT_DIR . '/' . $path) ? ' Файл модели пока не найден — до загрузки показывается демонстрационная.' : ''));
        }
        redirect('admin.php#cars');
    }
}

$orders = db()->query('SELECT o.*, c.brand, c.model FROM orders o LEFT JOIN cars c ON c.id = o.car_id ORDER BY o.id DESC LIMIT 100')->fetchAll();
$cars = db()->query('SELECT * FROM cars ORDER BY country, brand')->fetchAll();
$allTrims = db()->query('SELECT t.*, c.brand, c.model, c.year, c.country FROM car_trims t JOIN cars c ON c.id = t.car_id ORDER BY c.country, c.brand, c.id, t.tier')->fetchAll();
$stats = db()->query("SELECT (SELECT COUNT(*) FROM users WHERE role='client') users, (SELECT COUNT(*) FROM orders) orders,
    (SELECT COUNT(*) FROM orders WHERE status NOT IN ('done')) active, (SELECT COUNT(*) FROM calculations) calcs")->fetch();
$t = tariffs();
$fld = fn(string $name, $value, string $label) => '<div class="col-6 col-md-3"><label class="form-label small" for="t_' . $name . '">' . e($label)
    . '</label><input class="form-control" id="t_' . $name . '" name="' . $name . '" value="' . e((string)$value) . '" inputmode="decimal"></div>';

page_header(['title' => 'Управление', 'description' => 'Панель менеджера ВостокАвто', 'keywords' => 'панель управления']);
?>
<section class="section-tight">
  <div class="container">
    <h1>Управление</h1>
    <div class="row g-3 my-3">
      <?php foreach (['Клиентов' => $stats['users'], 'Заявок всего' => $stats['orders'], 'В работе' => $stats['active'], 'Сохранённых расчётов' => $stats['calcs']] as $l => $val): ?>
        <div class="col-6 col-md-3"><div class="panel"><div class="small" style="color:var(--steel)"><?= $l ?></div><div class="display" style="font-size:1.6rem"><?= (int)$val ?></div></div></div>
      <?php endforeach ?>
    </div>

    <h2 id="orders" class="mt-5">Заявки</h2>
    <div class="panel table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Номер</th><th>Клиент</th><th>Машина, город</th><th>Статус</th></tr></thead>
        <tbody>
        <?php if (!$orders): ?><tr><td colspan="4">Заявок пока нет — они появятся после отправки формы на сайте.</td></tr><?php endif ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['number']) ?></strong><br><span class="small" style="color:var(--steel)"><?= e(date('d.m.Y H:i', strtotime($o['created_at']))) ?></span></td>
            <td><?= e($o['name']) ?><br><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $o['phone'])) ?>"><?= e($o['phone']) ?></a>
              <?php if ($o['comment']): ?><br><span class="small" style="color:var(--steel)"><?= e(mb_strimwidth($o['comment'], 0, 120, '…')) ?></span><?php endif ?></td>
            <td><?= $o['brand'] ? e($o['brand'] . ' ' . $o['model']) : 'подбор' ?><br><span class="small"><?= e($o['city']) ?><?= $o['budget'] ? ', до ' . rub((float)$o['budget']) : '' ?></span></td>
            <td>
              <form method="post" action="admin.php" class="d-flex flex-wrap gap-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                <select class="form-select form-select-sm" name="status" aria-label="Статус заявки <?= e($o['number']) ?>" style="max-width:230px">
                  <?php foreach (ORDER_STATUSES as $k => $label): ?><option value="<?= $k ?>"<?= $k === $o['status'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?>
                </select>
                <input class="form-control form-control-sm" name="note" placeholder="Комментарий для клиента" style="max-width:220px" aria-label="Комментарий">
                <button class="btn btn-sm btn-sea" type="submit">Сохранить</button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>

    <h2 id="tariffs" class="mt-5">Тарифы и сборы</h2>
    <form method="post" action="admin.php" class="panel row g-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="tariffs">
      <?= $fld('as_of', $t['as_of'], 'Тарифы действуют на дату') ?>
      <?= $fld('commission_rub', $t['commission_rub'], 'Услуги компании, ₽') ?>
      <?= $fld('broker', $t['russia']['broker'], 'Брокер, ₽') ?>
      <?= $fld('svh', $t['russia']['svh'], 'Порт и СВХ, ₽') ?>
      <?= $fld('sbkts_epts', $t['russia']['sbkts_epts'], 'СБКТС и ЭПТС, ₽') ?>
      <?= $fld('truck_base', $t['delivery']['truck']['base'], 'Автовоз: база, ₽') ?>
      <?= $fld('truck_per_km', $t['delivery']['truck']['per_km'], 'Автовоз: ₽ за км') ?>
      <?= $fld('rail_base', $t['delivery']['rail']['base'], 'ЖД: база, ₽') ?>
      <?= $fld('rail_per_km', $t['delivery']['rail']['per_km'], 'ЖД: ₽ за км') ?>
      <?= $fld('JP_local', $t['countries']['JP']['local_fees'], 'Япония: расходы, ¥') ?>
      <?= $fld('JP_freight', $t['countries']['JP']['freight_usd'], 'Япония: фрахт, $') ?>
      <?= $fld('KR_local', $t['countries']['KR']['local_fees'], 'Корея: расходы, ₩') ?>
      <?= $fld('KR_freight', $t['countries']['KR']['freight_usd'], 'Корея: фрахт, $') ?>
      <?= $fld('CN_local', $t['countries']['CN']['local_fees'], 'Китай: расходы, ¥') ?>
      <?= $fld('CN_freight', $t['countries']['CN']['freight_usd'], 'Китай: фрахт, $') ?>
      <?= $fld('util_base', $t['util']['base'], 'Утильсбор: базовая ставка, ₽') ?>
      <?= $fld('util_max_hp', $t['util']['pref_max_hp'], 'Льгота по утильсбору до, л. с.') ?>
      <div class="col-12"><button class="btn btn-crane" type="submit">Сохранить тарифы</button></div>
    </form>

    <h2 id="cars" class="mt-5">Машины и 3D-модели</h2>
    <p>Положите файл модели в папку <code>assets/models</code> и впишите путь, например <code>assets/models/honda-vezel.glb</code>. Для моделей с лицензией CC BY обязательно укажите автора и лицензию.</p>
    <div class="panel table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Машина</th><th>На главной</th><th>3D-модель и автор</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cars as $c): $fid = 'car' . (int)$c['id']; ?>
          <tr>
            <td><a href="car.php?id=<?= (int)$c['id'] ?>"><?= e(car_title($c)) ?> <?= (int)$c['year'] ?></a><br><span class="small" style="color:var(--steel)"><?= e(country_info($c['country'])['name']) ?></span></td>
            <td><input class="form-check-input" type="checkbox" name="featured" value="1" form="<?= $fid ?>"<?= $c['featured'] ? ' checked' : '' ?> aria-label="Показывать на главной"></td>
            <td>
              <input class="form-control form-control-sm mb-1" name="model_path" form="<?= $fid ?>" value="<?= e($c['model_path']) ?>" placeholder="assets/models/....glb" aria-label="Путь к модели">
              <input class="form-control form-control-sm" name="model_credit" form="<?= $fid ?>" value="<?= e($c['model_credit']) ?>" placeholder="Автор, название, лицензия CC BY 4.0" aria-label="Автор модели">
            </td>
            <td><form id="<?= $fid ?>" method="post" action="admin.php"><?= csrf_field() ?><input type="hidden" name="action" value="car"><input type="hidden" name="car_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-sea" type="submit">Сохранить</button></form></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<section class="section-tight pt-0">
  <div class="container">
    <h2 id="trims">Комплектации</h2>
    <p>Цена — в валюте страны покупки. Своя 3D-модель комплектации показывается вместо модели машины; если поле пустое — берётся модель машины или демонстрационная с отделкой по уровню комплектации.</p>
    <div class="panel table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Машина и комплектация</th><th>Цена</th><th>Л. с.</th><th>3D-модель и автор</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($allTrims as $t): $fid = 'trim' . (int)$t['id']; ?>
          <tr>
            <td><?= e($t['brand'] . ' ' . $t['model'] . ' ' . $t['year']) ?><br><strong><?= e($t['name']) ?></strong> <span class="small" style="color:var(--steel)"><?= e(TIER_LABELS[(int)$t['tier']]) ?></span></td>
            <td><input class="form-control form-control-sm" name="price_local" form="<?= $fid ?>" value="<?= (int)$t['price_local'] ?>" inputmode="numeric" style="width:130px" aria-label="Цена"> <span class="small"><?= country_info($t['country'])['sign'] ?></span></td>
            <td><input class="form-control form-control-sm" name="power_hp" form="<?= $fid ?>" value="<?= (int)$t['power_hp'] ?>" inputmode="numeric" style="width:80px" aria-label="Мощность"></td>
            <td>
              <input class="form-control form-control-sm mb-1" name="model_path" form="<?= $fid ?>" value="<?= e($t['model_path']) ?>" placeholder="assets/models/....glb" aria-label="Путь к модели">
              <input class="form-control form-control-sm" name="model_credit" form="<?= $fid ?>" value="<?= e($t['model_credit']) ?>" placeholder="Автор, название, лицензия" aria-label="Автор модели">
            </td>
            <td><form id="<?= $fid ?>" method="post" action="admin.php"><?= csrf_field() ?><input type="hidden" name="action" value="trim"><input type="hidden" name="trim_id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-sea" type="submit">Сохранить</button></form></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php page_footer();
