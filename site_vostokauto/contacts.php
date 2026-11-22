<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
page_header([
    'title' => 'Контакты офиса в Красноярске',
    'description' => 'Офис ВостокАвто в Красноярске: адрес, телефон, режим работы. Консультации по привозу авто из Японии, Кореи и Китая по всей России.',
    'keywords' => 'ВостокАвто контакты, авто из Японии Красноярск, офис подбора авто Красноярск',
    'active' => 'contacts',
]);
?>
<section class="section-tight">
  <div class="container">
    <h1>Контакты</h1>
    <div class="row g-4 mt-1">
      <div class="col-lg-5">
        <div class="panel h-100">
          <h2 class="h3">Офис в Красноярске</h2>
          <table class="spec-table">
            <tr><th>Адрес</th><td><?= e(SITE_ADDRESS) ?></td></tr>
            <tr><th>Телефон</th><td><a href="tel:<?= preg_replace('/[^+0-9]/', '', SITE_PHONE) ?>"><?= SITE_PHONE ?></a></td></tr>
            <tr><th>Почта</th><td><a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a></td></tr>
            <tr><th>Работаем</th><td>Пн–Сб 9:00–19:00, Вс — выходной</td></tr>
            <tr><th>Площадка выдачи</th><td>Владивосток, Красноярск — по договорённости</td></tr>
          </table>
          <p class="mt-3">Консультация бесплатна: позвоните или оставьте заявку — посчитаем любую машину под ключ.</p>
          <a class="btn btn-crane" href="order.php">Оставить заявку</a>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="panel h-100">
          <h2 class="h3">Как добраться</h2>
          <p>Остановка «Площадь Предмостная», 3 минуты пешком. Парковка для клиентов во дворе бизнес-центра.</p>
          <!-- Карта: на хостинге замените на код карты из конструктора Яндекс Карт -->
          <svg viewBox="0 0 600 300" role="img" aria-label="Схема проезда к офису" style="width:100%;height:auto;border-radius:12px;background:#e4ebf0">
            <path d="M0 210 C150 190 250 240 600 170" stroke="#9ab7cc" stroke-width="34" fill="none"/>
            <text x="470" y="160" font-size="14" fill="#5b7183" font-family="Golos Text, sans-serif">р. Енисей</text>
            <path d="M80 0 L140 300 M0 90 L600 60 M330 0 L300 300" stroke="#ffffff" stroke-width="12"/>
            <text x="350" y="50" font-size="13" fill="#5b7183" font-family="Golos Text, sans-serif">ул. Партизана Железняка</text>
            <circle cx="318" cy="72" r="12" fill="#f5b700" stroke="#0e2233" stroke-width="3"/>
            <text x="336" y="100" font-size="15" font-weight="600" fill="#0e2233" font-family="Golos Text, sans-serif">ВостокАвто, оф. 305</text>
          </svg>
        </div>
      </div>
    </div>
  </div>
</section>
<?php page_footer();
