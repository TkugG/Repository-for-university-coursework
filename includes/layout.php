<?php
declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/config/security.php';

function renderLayoutStart(string $activePage, string $pageTitle): void
{
    sendSecurityHeaders(false);
    initSecureSession();
    $csrfToken = getCsrfToken();

    $safeTitle = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');
    $safePage = htmlspecialchars($activePage, ENT_QUOTES, 'UTF-8');
    $safeCsrf = htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8');

    $isCalc = $activePage === 'calculator';
    $isPets = $activePage === 'pets';
    $isGuide = $activePage === 'guide';
    $isAuth = $activePage === 'auth';

    $loggedIn = isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
    $userName = $loggedIn ? (string)($_SESSION['user_name'] ?? 'ผู้ใช้งาน') : '';
    $safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $safeCsrf ?>">
    <title><?= $safeTitle ?> — Pet Nutrition</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/studio.css?v=4.1">
</head>
<body data-page="<?= $safePage ?>" data-species="dog">

    <div id="toast-container" class="toast-stack" aria-live="polite" aria-atomic="true"></div>

    <div class="app-shell">
        <!-- Desktop Left Navigation Rail (>= 960px) -->
        <aside class="app-sidebar" aria-label="เมนูหลัก">
            <a href="index.php" class="sidebar-brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor" focusable="false">
                        <ellipse cx="7.2" cy="8.8" rx="2.1" ry="2.6" transform="rotate(-18 7.2 8.8)"/>
                        <ellipse cx="11.2" cy="6.2" rx="1.9" ry="2.5" transform="rotate(-5 11.2 6.2)"/>
                        <ellipse cx="15.3" cy="6.8" rx="1.9" ry="2.5" transform="rotate(10 15.3 6.8)"/>
                        <ellipse cx="18.3" cy="10.2" rx="1.8" ry="2.3" transform="rotate(24 18.3 10.2)"/>
                        <path d="M12.2 11.2c-3 0-5.4 2.4-5.5 5-.1 1.7 1.3 3 3 2.8 1-.1 1.7-.5 2.5-.5s1.5.4 2.5.5c1.7.2 3.1-1.1 3-2.8-.1-2.6-2.5-5-5.5-5z"/>
                    </svg>
                </span>
                <span class="brand-meta">
                    <span class="brand-name">Pet Nutrition</span>
                    <span class="brand-tag">Vet Diet Atelier</span>
                </span>
            </a>

            <nav class="sidebar-nav">
                <a href="index.php" class="nav-link<?= $isCalc ? ' is-active' : '' ?>"<?= $isCalc ? ' aria-current="page"' : '' ?>>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="3" width="16" height="18" rx="3"/>
                        <line x1="8" y1="8" x2="16" y2="8"/>
                        <line x1="8" y1="13" x2="10" y2="13"/>
                        <line x1="14" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="10" y2="17"/>
                        <line x1="14" y1="17" x2="16" y2="17"/>
                    </svg>
                    <span>คำนวณโภชนาการ</span>
                </a>
                <a href="pets.php" class="nav-link<?= $isPets ? ' is-active' : '' ?>"<?= $isPets ? ' aria-current="page"' : '' ?>>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        <line x1="9" y1="7" x2="16" y2="7"/>
                        <line x1="9" y1="11" x2="14" y2="11"/>
                    </svg>
                    <span>สมุดสัตว์เลี้ยง</span>
                </a>
                <a href="guide.php" class="nav-link<?= $isGuide ? ' is-active' : '' ?>"<?= $isGuide ? ' aria-current="page"' : '' ?>>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 16v-4"/>
                        <path d="M12 8h.01"/>
                    </svg>
                    <span>คู่มือ AAFCO</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div id="sidebar-guest"<?= $loggedIn ? ' hidden' : '' ?>>
                    <a href="auth.php" class="sidebar-auth-btn<?= $isAuth ? ' is-active' : '' ?>">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        <span>เข้าสู่ระบบ / สมัคร</span>
                    </a>
                </div>
                <div id="sidebar-user" class="sidebar-user-card"<?= $loggedIn ? '' : ' hidden' ?>>
                    <div class="user-card-meta">
                        <span class="user-card-label">เข้าสู่ระบบแล้ว</span>
                        <span id="user-display-name" class="user-card-name"><?= $safeUserName ?></span>
                    </div>
                    <button type="button" id="btn-logout" class="btn-sidebar-logout">ออกจากระบบ</button>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Column -->
        <div class="app-main">
            <!-- Mobile Slim Top Header (< 960px) -->
            <header class="mobile-topbar">
                <a href="index.php" class="mobile-brand">
                    <span class="brand-mark brand-mark-sm" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor" focusable="false">
                            <ellipse cx="7.2" cy="8.8" rx="2.1" ry="2.6" transform="rotate(-18 7.2 8.8)"/>
                            <ellipse cx="11.2" cy="6.2" rx="1.9" ry="2.5" transform="rotate(-5 11.2 6.2)"/>
                            <ellipse cx="15.3" cy="6.8" rx="1.9" ry="2.5" transform="rotate(10 15.3 6.8)"/>
                            <ellipse cx="18.3" cy="10.2" rx="1.8" ry="2.3" transform="rotate(24 18.3 10.2)"/>
                            <path d="M12.2 11.2c-3 0-5.4 2.4-5.5 5-.1 1.7 1.3 3 3 2.8 1-.1 1.7-.5 2.5-.5s1.5.4 2.5.5c1.7.2 3.1-1.1 3-2.8-.1-2.6-2.5-5-5.5-5z"/>
                        </svg>
                    </span>
                    <span class="mobile-brand-name">Pet Nutrition</span>
                </a>
                <a href="auth.php" id="mobile-auth-badge" class="mobile-auth-pill">
                    <?= $loggedIn ? $safeUserName : 'เข้าสู่ระบบ' ?>
                </a>
            </header>

            <main class="workspace-content">
    <?php
}

function renderLayoutEnd(): void
{
    $isCalc = ($GLOBALS['__activePage'] ?? '') === 'calculator';
    $isPets = ($GLOBALS['__activePage'] ?? '') === 'pets';
    $isGuide = ($GLOBALS['__activePage'] ?? '') === 'guide';
    $isAuth = ($GLOBALS['__activePage'] ?? '') === 'auth';
    ?>
            </main>

            <footer class="workspace-footer">
                Pet Nutrition &middot; คำนวณตามเกณฑ์ AAFCO/NRC (เพื่อการดูแลเบื้องต้น ไม่แทนคำแนะนำสัตวแพทย์)
            </footer>
        </div>
    </div>

    <!-- Mobile Fixed Bottom Navigation (< 960px) -->
    <nav class="mobile-bottom-nav" aria-label="แถบนำทางด้านล่าง">
        <a href="index.php" class="bottom-tab<?= $isCalc ? ' is-active' : '' ?>"<?= $isCalc ? ' aria-current="page"' : '' ?>>
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="3" width="16" height="18" rx="3"/>
                <line x1="8" y1="8" x2="16" y2="8"/>
                <line x1="8" y1="13" x2="16" y2="13"/>
                <line x1="8" y1="17" x2="12" y2="17"/>
            </svg>
            <span>คำนวณ</span>
        </a>
        <a href="pets.php" class="bottom-tab<?= $isPets ? ' is-active' : '' ?>"<?= $isPets ? ' aria-current="page"' : '' ?>>
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
            </svg>
            <span>สัตว์เลี้ยง</span>
        </a>
        <a href="guide.php" class="bottom-tab<?= $isGuide ? ' is-active' : '' ?>"<?= $isGuide ? ' aria-current="page"' : '' ?>>
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 16v-4"/>
                <path d="M12 8h.01"/>
            </svg>
            <span>คู่มือ</span>
        </a>
        <a href="auth.php" class="bottom-tab<?= $isAuth ? ' is-active' : '' ?>"<?= $isAuth ? ' aria-current="page"' : '' ?>>
            <svg class="tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 20c1.5-4 14.5-4 16 0"/>
            </svg>
            <span>บัญชี</span>
        </a>
    </nav>

    <script src="assets/js/app.js?v=4.0" defer></script>
</body>
</html>
    <?php
}
