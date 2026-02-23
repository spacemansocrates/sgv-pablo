<?php
require __DIR__ . '/customer_rep/bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= h($app['name']) ?> — <?= h($pageTitle) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<?php require __DIR__ . '/customer_rep/partials/styles.php'; ?>
</head>

<body>
  <div class="bgfx"></div>

  <div class="app">
<?php require __DIR__ . '/customer_rep/partials/sidebar.php'; ?>
    <main class="main">
<?php require __DIR__ . '/customer_rep/partials/topbar.php'; ?>
<?php require __DIR__ . '/customer_rep/partials/page_content.php'; ?>
    </main>
  </div>

<?php require __DIR__ . '/customer_rep/partials/ai_modal.php'; ?>
<?php require __DIR__ . '/customer_rep/partials/scripts.php'; ?>
</body>
</html>
