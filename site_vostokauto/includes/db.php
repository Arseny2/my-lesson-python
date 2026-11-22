<?php
declare(strict_types=1);

/**
 * База данных SQLite: файл data/vostokauto.sqlite создаётся сам при первом открытии сайта.
 * SQLite не требует отдельного сервера БД - подходит для любого PHP-хостинга.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $fresh = !file_exists(DB_PATH);
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($fresh) {
        create_schema($pdo);
        seed($pdo);
    }
    migrate($pdo);
    return $pdo;
}

/** Обновление старой базы: добавить колонки, появившиеся в новых версиях сайта. */
function migrate(PDO $pdo): void
{
    $cols = array_column($pdo->query('PRAGMA table_info(cars)')->fetchAll(), 'name');
    if (!in_array('model_path', $cols, true)) $pdo->exec("ALTER TABLE cars ADD COLUMN model_path TEXT NOT NULL DEFAULT ''");
    if (!in_array('model_credit', $cols, true)) $pdo->exec("ALTER TABLE cars ADD COLUMN model_credit TEXT NOT NULL DEFAULT ''");
    // комплектации появились во второй версии сайта
    create_trims_table($pdo);
    if ((int)$pdo->query('SELECT COUNT(*) FROM car_trims')->fetchColumn() === 0) seed_trims($pdo);
    $cols = array_column($pdo->query('PRAGMA table_info(calculations)')->fetchAll(), 'name');
    if (!in_array('trim_id', $cols, true)) $pdo->exec('ALTER TABLE calculations ADD COLUMN trim_id INTEGER');
    $cols = array_column($pdo->query('PRAGMA table_info(orders)')->fetchAll(), 'name');
    if (!in_array('trim_id', $cols, true)) $pdo->exec('ALTER TABLE orders ADD COLUMN trim_id INTEGER');
}

function create_schema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        phone TEXT NOT NULL DEFAULT '',
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'client',
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE cars (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        country TEXT NOT NULL,           -- JP, KR, CN
        brand TEXT NOT NULL,
        model TEXT NOT NULL,
        trim TEXT NOT NULL DEFAULT '',
        year INTEGER NOT NULL,
        engine_cc INTEGER NOT NULL,
        power_hp INTEGER NOT NULL,
        fuel TEXT NOT NULL,              -- бензин, дизель, гибрид
        drive TEXT NOT NULL,             -- передний, полный, задний
        body TEXT NOT NULL,              -- sedan, crossover, suv, hatch, minivan
        color TEXT NOT NULL,             -- цвет кузова для 3D-модели, #rrggbb
        color_name TEXT NOT NULL,
        mileage_km INTEGER NOT NULL,
        price_local INTEGER NOT NULL,    -- цена в валюте страны
        description TEXT NOT NULL,
        featured INTEGER NOT NULL DEFAULT 0,
        model_path TEXT NOT NULL DEFAULT '',     -- своя 3D-модель .glb в assets/models (пусто - демонстрационная)
        model_credit TEXT NOT NULL DEFAULT ''    -- автор и лицензия модели (обязательно для CC BY)
    );
    CREATE TABLE favorites (
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        car_id INTEGER NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
        PRIMARY KEY (user_id, car_id)
    );
    CREATE TABLE calculations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        car_id INTEGER REFERENCES cars(id) ON DELETE SET NULL,
        title TEXT NOT NULL,
        params TEXT NOT NULL,            -- JSON входных данных
        result TEXT NOT NULL,            -- JSON результата
        total_rub REAL NOT NULL,
        locked_until TEXT NOT NULL,      -- до какого момента действует зафиксированный курс
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        number TEXT NOT NULL UNIQUE,
        user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
        car_id INTEGER REFERENCES cars(id) ON DELETE SET NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        email TEXT NOT NULL DEFAULT '',
        city TEXT NOT NULL,
        budget INTEGER NOT NULL DEFAULT 0,
        comment TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'new',
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
        updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE order_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
        status TEXT NOT NULL,
        note TEXT NOT NULL DEFAULT '',
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE settings (
        key TEXT PRIMARY KEY,
        value TEXT NOT NULL
    );
    SQL);
}

/** Тарифы и сборы по умолчанию. Всё, что меняется со временем, правится в панели управления. */
function default_tariffs(): array
{
    return [
        'as_of' => '01.11.2026',
        'commission_rub' => 50000,           // услуги компании: подбор, проверка, сопровождение
        'countries' => [
            'JP' => ['local_fees' => 90000, 'freight_usd' => 900, 'sea_days' => 4, 'buy_days' => 10],
            'KR' => ['local_fees' => 1300000, 'freight_usd' => 1100, 'sea_days' => 3, 'buy_days' => 12],
            'CN' => ['local_fees' => 9000, 'freight_usd' => 1400, 'sea_days' => 7, 'buy_days' => 14],
        ],
        'russia' => [
            'broker' => 30000,               // таможенный брокер
            'svh' => 18000,                  // склад временного хранения и погрузка в порту
            'sbkts_epts' => 32000,           // СБКТС и электронный ПТС
        ],
        'customs_days' => 7,
        // Таможенный сбор за оформление по таможенной стоимости, ₽ (верхняя граница => сбор)
        'customs_fee' => [
            [200000, 1231], [450000, 2462], [1200000, 4924], [2700000, 13541],
            [4200000, 18465], [5500000, 21344], [7000000, 24218], [10000000, 28307], [null, 73860],
        ],
        // Утилизационный сбор для личного пользования
        'util' => [
            'base' => 20000,
            'pref_new' => 0.17, 'pref_old' => 0.26,      // льготные коэффициенты
            'pref_max_hp' => 160, 'pref_max_cc' => 3000,  // льгота: не мощнее 160 л. с. и не больше 3000 см³
            // коэффициенты выше льготы: [макс. объём см³, до 3 лет, старше 3 лет]
            'commercial' => [[1000, 9.01, 23.0], [2000, 33.37, 58.7], [3000, 93.77, 141.97], [3500, 107.67, 164.84], [null, 137.11, 180.24]],
        ],
        'delivery' => [
            'truck' => ['name' => 'Автовоз', 'base' => 15000, 'per_km' => 10.5, 'km_per_day' => 550],
            'rail' => ['name' => 'Железная дорога', 'base' => 32000, 'per_km' => 6.8, 'km_per_day' => 750],
        ],
    ];
}

function seed(PDO $pdo): void
{
    $pdo->prepare('INSERT INTO settings(key, value) VALUES (?, ?)')
        ->execute(['tariffs', json_encode(default_tariffs(), JSON_UNESCAPED_UNICODE)]);

    // Администратор для демонстрации. Пароль обязательно сменить после размещения на хостинге.
    $pdo->prepare('INSERT INTO users(email, name, phone, password_hash, role) VALUES (?,?,?,?,?)')
        ->execute(['admin@vostokauto.example', 'Менеджер ВостокАвто', SITE_PHONE,
                   password_hash('VostokAdmin2026', PASSWORD_DEFAULT), 'admin']);

    $cars = [
        // country, brand, model, trim, year, cc, hp, fuel, drive, body, color, color_name, mileage, price, description, featured
        ['JP', 'Honda', 'Vezel', 'e:HEV Z', 2023, 1496, 131, 'гибрид', 'передний', 'crossover', '#8a2f3b', 'тёмно-красный', 21000, 2690000,
            'Экономичный гибридный кроссовер для города: расход около 5 л на 100 км. Аукционная оценка 4.5 — без окрасов и ДТП.', 1],
        ['JP', 'Toyota', 'Corolla Fielder', 'Hybrid G', 2022, 1496, 100, 'гибрид', 'передний', 'hatch', '#d8dde2', 'серебристый', 38000, 1590000,
            'Практичный универсал с большим багажником. Одна из самых популярных машин для привоза: недорогое обслуживание.', 0],
        ['JP', 'Toyota', 'RAV4', 'Adventure 4WD', 2021, 1986, 171, 'бензин', 'полный', 'crossover', '#4b5a3a', 'оливковый', 44000, 3150000,
            'Полный привод и клиренс 200 мм. Мощность выше 160 л. с. — утильсбор считается по полной ставке, смотрите расчёт.', 0],
        ['JP', 'Toyota', 'Alphard', 'Executive Lounge', 2021, 2493, 182, 'бензин', 'передний', 'minivan', '#121417', 'чёрный', 52000, 5400000,
            'Флагманский минивэн с креслами второго ряда «как в бизнес-классе». Для семьи или трансфера.', 1],
        ['JP', 'Mazda', 'CX-5', '20S Proactive', 2022, 1997, 156, 'бензин', 'передний', 'crossover', '#a3121f', 'красный «Soul Red»', 27000, 2550000,
            'Атмосферный мотор без турбины и надёжный автомат. Мощность 156 л. с. — проходит по льготному утильсбору.', 0],
        ['JP', 'Subaru', 'Forester', 'Touring', 2021, 1795, 136, 'бензин', 'полный', 'crossover', '#2b4f6e', 'синий', 39000, 2350000,
            'Постоянный полный привод — для сибирской зимы и дачи. Свежий рестайлинг.', 0],
        ['JP', 'Honda', 'Freed', 'Hybrid Crosstar', 2022, 1496, 110, 'гибрид', 'передний', 'minivan', '#6e8f8a', 'серо-зелёный', 30000, 2190000,
            'Компактный минивэн на 6 мест со сдвижными дверями. Легко паркуется, мало тратит.', 0],
        ['KR', 'Hyundai', 'Palisade', 'Calligraphy AWD', 2022, 2199, 202, 'дизель', 'полный', 'suv', '#e7e5df', 'белый перламутр', 48000, 41000000,
            'Большой семиместный внедорожник с дизелем. Корейская комплектация «максимальная».', 1],
        ['KR', 'Kia', 'Sorento', 'Signature', 2022, 2497, 194, 'бензин', 'полный', 'suv', '#2a2e33', 'графит', 36000, 32500000,
            'Семь мест, полный привод, проекция на лобовое стекло. Хороший баланс цены и оснащения.', 0],
        ['KR', 'Kia', 'K5', 'Noblesse', 2022, 1999, 160, 'бензин', 'передний', 'sedan', '#3c4f63', 'серо-синий', 29000, 21500000,
            'Седан бизнес-класса по цене среднего. 160 л. с. — ровно на границе льготного утильсбора.', 0],
        ['KR', 'Genesis', 'G80', '2.5T AWD', 2021, 2497, 304, 'бензин', 'полный', 'sedan', '#1c2433', 'тёмно-синий', 41000, 39500000,
            'Премиальный седан с богатой отделкой. Пример того, как мощность меняет итоговую цену.', 0],
        ['KR', 'Hyundai', 'Tucson', 'Inspiration 1.6T', 2023, 1598, 180, 'бензин', 'полный', 'crossover', '#5d6b75', 'серый', 18000, 27800000,
            'Свежий кроссовер с турбомотором и полным приводом.', 0],
        ['CN', 'Geely', 'Monjaro', 'Flagship 4WD', 2023, 1969, 238, 'бензин', 'полный', 'crossover', '#b9bec4', 'серебристый', 15000, 165000,
            'Флагманский кроссовер Geely на платформе Volvo. В Китае стоит заметно дешевле, чем у дилеров в России.', 1],
        ['CN', 'Chery', 'Tiggo 8 Pro Max', '2.0T 4WD', 2023, 1998, 254, 'бензин', 'полный', 'suv', '#33373d', 'тёмно-серый', 12000, 139000,
            'Семиместный кроссовер с мощным турбомотором и богатым оснащением.', 0],
        ['CN', 'Haval', 'Jolion', '1.5T', 2023, 1497, 150, 'бензин', 'передний', 'crossover', '#2f6f8f', 'бирюзовый', 9000, 82000,
            'Компактный городской кроссовер. 150 л. с. — льготный утильсбор, итог получается одним из самых доступных.', 0],
        ['CN', 'Changan', 'UNI-V', '1.5T Sport', 2023, 1494, 188, 'бензин', 'передний', 'sedan', '#c8102e', 'красный', 11000, 98000,
            'Лифтбек со спортивным дизайном и активным спойлером.', 0],
        ['CN', 'BYD', 'Song Plus', 'DM-i 110 km', 2023, 1498, 110, 'гибрид', 'передний', 'crossover', '#f1f2f4', 'белый', 14000, 145000,
            'Подключаемый гибрид: до 110 км на электричестве. Для таможни считается как машина с ДВС 1.5 л.', 0],
        ['CN', 'Toyota', 'Camry', '2.0 Deluxe', 2022, 1987, 177, 'бензин', 'передний', 'sedan', '#ececec', 'белый', 32000, 152000,
            'Китайская сборка Camry — та же надёжность, цена ниже японской.', 0],
    ];
    $st = $pdo->prepare('INSERT INTO cars(country, brand, model, trim, year, engine_cc, power_hp, fuel, drive, body, color,
        color_name, mileage_km, price_local, description, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($cars as $c) $st->execute($c);
}

function tariffs(): array
{
    static $t = null;
    if ($t === null) {
        $row = db()->query("SELECT value FROM settings WHERE key = 'tariffs'")->fetch();
        $t = $row ? json_decode($row['value'], true) : default_tariffs();
    }
    return $t;
}

function save_tariffs(array $t): void
{
    db()->prepare("INSERT OR REPLACE INTO settings(key, value) VALUES ('tariffs', ?)")
        ->execute([json_encode($t, JSON_UNESCAPED_UNICODE)]);
}
