    <!-- SIDEBAR -->
    <aside class="sidebar pxcard">
      <div class="sideBrand">
        <div class="sideLogo" aria-hidden="true">
          <img src="logo.png" alt="">
        </div>
        <div class="sideText">
          <b><?= h($app['name']) ?></b>
          <small>Customer Rep</small>
        </div>
      </div>

      <div class="sideChips">
        <span class="chip"><span class="dot"></span><?= h($app['status']) ?></span>
        <span class="chip"><i data-lucide="badge-check" style="width:14px;height:14px;"></i><?= h($app['user']) ?></span>
      </div>

      <nav class="sideNav" aria-label="Navigation">
        <?php foreach($nav as $key => $item): ?>
          <a class="sideLink <?= $p === $key ? 'active' : '' ?>" href="?p=<?= h($key) ?>">
            <i data-lucide="<?= h($item['icon']) ?>" style="width:16px;height:16px;"></i>
            <span><?= h($item['label']) ?></span>
            <?php if($p === $key): ?><em class="sidePing"></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="sideBottom">
        <button class="btn primary" type="button" id="openAi">
          <i data-lucide="sparkles" style="width:16px;height:16px;"></i>AI Console
        </button>
        <button class="btn" type="button">
          <i data-lucide="clipboard-plus" style="width:16px;height:16px;"></i>New Job
        </button>
        <button class="btn warn" type="button">
          <i data-lucide="bell" style="width:16px;height:16px;"></i>Reminders
        </button>
      </div>
    </aside>


