<?php
require_once __DIR__ . '/includes/bootstrap.php';
render_head('QrNfcMenu — Telegram', [
    '<script src="https://telegram.org/js/telegram-web-app.js"></script>'
]);
?>
<body>
  <header class="topbar">
    <div class="container topbar-inner">
      <div class="brand">
        <img id="brandLogo" class="brand-logo" src="assets/brand-logo.png" alt="QrNfcMenu" />
        <div style="min-width:0;">
          <h1 id="brandName" class="brand-title hidden">QrNfcMenu</h1>
          <div id="brandTag" class="brand-sub hidden"></div>
        </div>
      </div>
      <div class="topbar-actions">
        <span id="tgUserBadge" class="pill pill-success hidden">Telegram ✓</span>
        <div id="langSwitch"></div>
      </div>
    </div>
  </header>

  <main class="container" style="padding:24px 16px 48px;max-width:620px;">
    <section class="hero" style="margin-top:0;">
      <div>
        <h2 id="tgTitle">Выберите способ заказа</h2>
        <p id="tgSub">Когда ваш заказ будет готов, бот @qrmenutst_bot пришлёт вам уведомление в Telegram.</p>
      </div>
    </section>

    <div class="form-grid" style="gap:16px;">
      <article class="panel-card" style="margin:0;">
        <h3 style="margin-top:0;">🪑 С ресторана (за столиком)</h3>
        <p class="muted" style="font-size:0.9rem;margin-top:0;">Выберите номер вашего столика и перейдите к меню:</p>
        <div style="display:flex;gap:10px;align-items:center;">
          <select id="tgTableSelect" class="select" style="flex:1;"></select>
          <button type="button" id="tgOpenTableBtn" class="btn btn-primary" style="white-space:nowrap;">Перейти к меню →</button>
        </div>
      </article>

      <article class="panel-card" style="margin:0;">
        <h3 style="margin-top:0;">🛵 Доставка на дом</h3>
        <p class="muted" style="font-size:0.9rem;margin-top:0;">Закажите блюда с доставкой по адресу и геолокации.</p>
        <a id="tgDeliveryLink" href="delivery.php" class="btn btn-secondary" style="width:100%;">Открыть доставку</a>
      </article>
    </div>
  </main>

  <script src="js/i18n.js"></script>
  <script src="js/telegram.js"></script>
  <script src="js/store.js"></script>
  <script src="js/ui.js"></script>
  <script>
    (async function () {
      const tgUser = window.TelegramNotify ? TelegramNotify.initWebApp() : null;
      if (tgUser && tgUser.id) {
        const badge = document.getElementById('tgUserBadge');
        badge.classList.remove('hidden');
        badge.textContent = 'Telegram: ' + (tgUser.first_name || tgUser.username || tgUser.id);
      }

      const db = await Store.init();
      UI.applyThemeAndBrand(db.settings);
      UI.renderLangSwitcher('langSwitch', function () {
        UI.applyThemeAndBrand(Store.getDb().settings);
      });

      const sel = document.getElementById('tgTableSelect');
      const count = (db.settings.cashier && db.settings.cashier.tableCount) || 12;
      for (let i = 1; i <= count; i++) {
        const opt = document.createElement('option');
        opt.value = String(i);
        opt.textContent = I18n.t('tableBadge', { num: i });
        sel.appendChild(opt);
      }

      const tgSuffix = tgUser && tgUser.id ? ('&tg_id=' + encodeURIComponent(tgUser.id)) : '';
      document.getElementById('tgOpenTableBtn').onclick = function () {
        window.location.href = 'table.php?table=' + encodeURIComponent(sel.value) + tgSuffix;
      };
      if (tgUser && tgUser.id) {
        document.getElementById('tgDeliveryLink').href = 'delivery.php?tg_id=' + encodeURIComponent(tgUser.id);
      }
    })();
  </script>
</body>
</html>
