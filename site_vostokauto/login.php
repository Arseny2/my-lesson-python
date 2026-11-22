<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';

$next = safe_next(get_param('next', post('next', 'account.php')));
if (current_user()) redirect($next);
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = post('email');
    // простая защита от перебора паролей: пауза после 5 неудачных попыток
    $_SESSION['login_fails'] = $_SESSION['login_fails'] ?? 0;
    if ($_SESSION['login_fails'] >= 5) sleep(2);
    if (attempt_login($email, post('password'))) {
        $_SESSION['login_fails'] = 0;
        flash('success', 'Вы вошли в личный кабинет.');
        redirect($next);
    }
    $_SESSION['login_fails']++;
    $error = 'Неверная почта или пароль.';
}
page_header([
    'title' => 'Вход в личный кабинет',
    'description' => 'Вход в личный кабинет ВостокАвто: сохранённые расчёты, избранные машины и статус заказов.',
    'keywords' => 'личный кабинет ВостокАвто, вход',
]);
?>
<section class="section-tight">
  <div class="container">
    <div class="auth-box panel">
      <h1 class="h2">Вход</h1>
      <form method="post" action="login.php" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php if ($error): ?><p class="text-danger" role="alert"><?= e($error) ?></p><?php endif ?>
        <div class="mb-3">
          <label class="form-label" for="lEmail">Почта</label>
          <input class="form-control" id="lEmail" name="email" type="email" value="<?= e($email) ?>" required autocomplete="email">
          <div class="invalid-feedback">Введите почту</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="lPass">Пароль</label>
          <input class="form-control" id="lPass" name="password" type="password" required autocomplete="current-password">
          <div class="invalid-feedback">Введите пароль</div>
        </div>
        <button class="btn btn-sea w-100" type="submit">Войти</button>
      </form>
      <p class="mt-3 mb-0">Нет аккаунта? <a href="register.php?next=<?= urlencode($next) ?>">Зарегистрируйтесь</a> — это минута.</p>
    </div>
  </div>
</section>
<?php page_footer();
