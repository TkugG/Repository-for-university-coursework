<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'ไม่พบหน้าที่ต้องการ - 404') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;600;700&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>?v=2.0">
</head>
<body>
    <main class="error-shell">
        <div class="error-card">
            <p class="error-code">404</p>
            <h1 class="page-title" style="margin-top: 16px;">ไม่พบหน้าที่คุณต้องการ</h1>
            <p class="page-subtitle" style="margin-bottom: 24px; word-break: break-all;">
                เส้นทาง <span class="mono"><?= e($requestUri ?? '/') ?></span> ไม่มีอยู่ในระบบ
            </p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">กลับสู่หน้าหลัก</a>
        </div>
    </main>
</body>
</html>
