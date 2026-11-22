<?php
declare(strict_types=1);

/**
 * Курсы валют Центробанка РФ (https://www.cbr.ru/scripts/XML_daily.asp).
 * Кэш на 6 часов в data/rates.json. Если ЦБ недоступен - последние сохранённые
 * или резервные курсы, и сайт честно пишет, откуда цифры.
 */
const RATE_CODES = ['USD', 'EUR', 'JPY', 'KRW', 'CNY'];

function fallback_rates(): array
{
    return ['USD' => 81.0, 'EUR' => 93.5, 'JPY' => 0.54, 'KRW' => 0.058, 'CNY' => 11.3];
}

function rates(): array
{
    static $memo = null;
    if ($memo) return $memo;

    $cached = is_file(RATES_CACHE) ? json_decode((string)file_get_contents(RATES_CACHE), true) : null;
    if ($cached && time() - ($cached['fetched_at'] ?? 0) < 6 * 3600) {
        return $memo = $cached;
    }
    $fresh = fetch_cbr_rates();
    if ($fresh) {
        @file_put_contents(RATES_CACHE, json_encode($fresh, JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $memo = $fresh;
    }
    if ($cached) {
        $cached['source'] = 'ЦБ РФ (последние сохранённые)';
        return $memo = $cached;
    }
    return $memo = ['rates' => fallback_rates(), 'date' => date('d.m.Y'), 'source' => 'резервные курсы', 'fetched_at' => 0];
}

function fetch_cbr_rates(): ?array
{
    $ctx = stream_context_create(['http' => ['timeout' => 4, 'user_agent' => 'VostokAuto/1.0']]);
    $xml = @file_get_contents('https://www.cbr.ru/scripts/XML_daily.asp', false, $ctx);
    if (!$xml) return null;
    $doc = @simplexml_load_string($xml);
    if (!$doc) return null;
    $out = [];
    foreach ($doc->Valute as $v) {
        $code = (string)$v->CharCode;
        if (in_array($code, RATE_CODES, true)) {
            // Value - цена Nominal единиц валюты, десятичная запятая
            $out[$code] = (float)str_replace(',', '.', (string)$v->Value) / max(1, (int)$v->Nominal);
        }
    }
    if (count($out) !== count(RATE_CODES)) return null;
    return ['rates' => $out, 'date' => (string)$doc['Date'], 'source' => 'ЦБ РФ', 'fetched_at' => time()];
}

function country_info(string $code): array
{
    return [
        'JP' => ['name' => 'Япония', 'in' => 'из Японии', 'currency' => 'JPY', 'sign' => '¥', 'port' => 'Иокогама'],
        'KR' => ['name' => 'Южная Корея', 'in' => 'из Кореи', 'currency' => 'KRW', 'sign' => '₩', 'port' => 'Пусан'],
        'CN' => ['name' => 'Китай', 'in' => 'из Китая', 'currency' => 'CNY', 'sign' => '¥', 'port' => 'Далянь'],
    ][$code] ?? throw new InvalidArgumentException('Неизвестная страна');
}
