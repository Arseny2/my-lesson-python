<?php
declare(strict_types=1);

/** Регистрация, вход и защита форм. */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) return $user = null;
    $st = db()->prepare('SELECT id, email, name, phone, role FROM users WHERE id = ?');
    $st->execute([$id]);
    return $user = ($st->fetch() ?: null);
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Войдите, чтобы открыть личный кабинет.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'account.php'));
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Доступ только для менеджеров');
    }
    return $u;
}

function login_user(int $id): void
{
    session_regenerate_id(true);   // защита от фиксации сессии
    $_SESSION['user_id'] = $id;
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function attempt_login(string $email, string $password): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([mb_strtolower($email)]);
    $u = $st->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        login_user((int)$u['id']);
        return $u;
    }
    return null;
}

function register_user(string $name, string $email, string $phone, string $password): array
{
    $errors = [];
    if (mb_strlen($name) < 2) $errors['name'] = 'Укажите имя';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Проверьте адрес почты';
    if (!preg_match('/^\+?[0-9 ()\-]{10,20}$/', $phone)) $errors['phone'] = 'Телефон в формате +7 900 000-00-00';
    if (mb_strlen($password) < 8) $errors['password'] = 'Пароль — не короче 8 символов';
    if (!$errors) {
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([mb_strtolower($email)]);
        if ($st->fetch()) $errors['email'] = 'Эта почта уже зарегистрирована — войдите';
    }
    if ($errors) return $errors;
    db()->prepare('INSERT INTO users(email, name, phone, password_hash) VALUES (?,?,?,?)')
        ->execute([mb_strtolower($email), $name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
    login_user((int)db()->lastInsertId());
    return [];
}

/** CSRF-токен: каждая форма отправляет его, сервер сверяет. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

function check_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Форма устарела. Обновите страницу и отправьте ещё раз.');
    }
}

/** Безопасный адрес для возврата после входа - только внутри сайта. */
function safe_next(string $next, string $default = 'account.php'): string
{
    return preg_match('#^[a-z0-9_\-]+\.php(\?[^\s]*)?$#i', ltrim($next, '/')) ? ltrim($next, '/') : $default;
}
