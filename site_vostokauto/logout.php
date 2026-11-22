<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
logout_user();
flash('info', 'Вы вышли из кабинета.');
redirect('index.php');
