<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <title><?= e($title ?? 'OpsDeck Helpdesk') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <?php if (!empty($useCharts)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>?v=2.0">
</head>
<body>
    <div id="app-shell" class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>

        <div class="app-main">
            <?php require __DIR__ . '/topbar.php'; ?>

            <main class="page-content">
                <?php require __DIR__ . '/flash.php'; ?>
                <?= $content ?>
            </main>

            <?php require __DIR__ . '/footer.php'; ?>
        </div>
    </div>

    <script src="<?= e(asset('/assets/js/app.js')) ?>?v=2.0"></script>
</body>
</html>
