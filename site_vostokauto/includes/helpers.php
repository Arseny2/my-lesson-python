<?php
declare(strict_types=1);

/** Экранирование для вывода в HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 1234567.8 -> «1 234 568 ₽» (неразрывные пробелы между разрядами). */
function rub(float $v): string
{
    return number_format(round($v), 0, ',', "\u{202F}") . "\u{00A0}₽";
}

function num(float $v, int $dec = 0): string
{
    return number_format($v, $dec, ',', "\u{202F}");
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_param(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Склонение: plural(5, 'день', 'дня', 'дней') -> 'дней'. */
function plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) return $many;
    if ($n1 > 1 && $n1 < 5) return $few;
    if ($n1 === 1) return $one;
    return $many;
}

/** Выбранный посетителем город (запоминаем в cookie на 90 дней). */
function current_city(): string
{
    $c = $_COOKIE['city'] ?? DEFAULT_CITY;
    return array_key_exists($c, cities()) ? $c : DEFAULT_CITY;
}

function remember_city(string $city): void
{
    if (array_key_exists($city, cities())) {
        setcookie('city', $city, ['expires' => time() + 90 * 86400, 'path' => '/', 'samesite' => 'Lax']);
        $_COOKIE['city'] = $city;
    }
}
