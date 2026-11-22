<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$next = safe_next(get_param('next', post('next', 'account.php')));
if (current_user()) redirect($next);
$errors = [];
$v = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (array_keys($v) as $k) $v[$k] = post($k);
    if (post('password') !== post('password2')) $errors['password2'] = 'Пароли не совпадают';
    if (!$errors) $errors = register_user($v['name'], $v['email'], $v['phone'], post('password'));
    if (!$errors) {
        flash('success', 'Аккаунт создан. Сохраняйте расчёты и следите за заказами здесь.');
        redirect($next);
    }
}
$err = fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
$fb = fn(string $k, string $d): string => '<div class="invalid-feedback">' . e($errors[$k] ?? $d) . '</div>';
page_header([
    'title' => 'Регистрация',
    'description' => 'Создайте личный кабинет ВостокАвто, чтобы сохранять расчёты с фиксированным курсом, избранные машины и следить за доставкой.',
    'keywords' => 'регистрация ВостокАвто, личный кабинет авто из Японии',
]);
?>
<section class="section-tight">
  <div class="container">
    <div class="auth-box panel">
      <h1 class="h2">Регистрация</h1>
      <p style="color:var(--steel)">В кабинете — сохранённые расчёты с курсом на 24 часа, избранное и статус заказа.</p>
      <form method="post" action="register.php" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="mb-3">
          <label class="form-label" for="rName">Имя</label>
          <input class="form-control<?= $err('name') ?>" id="rName" name="name" value="<?= e($v['name']) ?>" required minlength="2" autocomplete="name"><?= $fb('name', 'Укажите имя') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="rEmail">Почта</label>
          <input class="form-control<?= $err('email') ?>" id="rEmail" name="email" type="email" value="<?= e($v['email']) ?>" required autocomplete="email"><?= $fb('email', 'Проверьте адрес почты') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="rPhone">Телефон</label>
          <input class="form-control<?= $err('phone') ?>" id="rPhone" name="phone" type="tel" value="<?= e($v['phone']) ?>" required pattern="\+?[0-9 ()\-]{10,20}" autocomplete="tel" placeholder="+7 900 000-00-00"><?= $fb('phone', 'Телефон в формате +7 900 000-00-00') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="rPass">Пароль</label>
          <input class="form-control<?= $err('password') ?>" id="rPass" name="password" type="password" required minlength="8" autocomplete="new-password"><?= $fb('password', 'Не короче 8 символов') ?>
        </div>
        <div class="mb-3">
          <label class="form-label" for="rPass2">Пароль ещё раз</label>
          <input class="form-control<?= $err('password2') ?>" id="rPass2" name="password2" type="password" required minlength="8" autocomplete="new-password"><?= $fb('password2', 'Повторите пароль') ?>
        </div>
        <button class="btn btn-crane w-100" type="submit">Создать аккаунт</button>
      </form>
      <p class="mt-3 mb-0">Уже есть аккаунт? <a href="login.php?next=<?= urlencode($next) ?>">Войдите</a></p>
    </div>
  </div>
</section>
<?php page_footer();
