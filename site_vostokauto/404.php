<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
http_response_code(404);
page_header(['title' => 'Страница не найдена', 'description' => 'Такой страницы на сайте ВостокАвто нет.', 'keywords' => '404']);
?>
<section>
  <div class="container" style="max-width:680px">
    <h1>Такой страницы нет</h1>
    <p class="lead-text">Возможно, машину уже продали или ссылка набрана с ошибкой. Начните с каталога — там все актуальные машины с ценой под ключ.</p>
    <a class="btn btn-crane" href="catalog.php">Открыть каталог</a>
    <a class="btn btn-line ms-2" href="index.php">На главную</a>
  </div>
</section>
<?php page_footer();
