      <!-- Header -->
      <div class="topbar">
        <div class="titleStack">
          <b><?= h($pageTitle) ?></b>
          <span>Customer contact - Quotes - Invoices - Payments - Kabaza tracking</span>
        </div>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
          <span class="chip">
            <i data-lucide="zap" style="width:14px;height:14px;"></i>POWER
            <span class="powerbar" aria-label="power">
              <?php for($i=1;$i<=3;$i++): ?>
                <?php $on = $i <= (int)$app['power']; $cls = $on ? "seg on p$i" : "seg"; ?>
                <span class="<?= $cls ?>"></span>
              <?php endfor; ?>
            </span>
          </span>

          <button class="btn primary" type="button" id="openAi2">
            <i data-lucide="terminal" style="width:16px;height:16px;"></i>Ask AI
          </button>
        </div>
      </div>


