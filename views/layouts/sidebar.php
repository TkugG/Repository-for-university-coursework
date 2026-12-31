<?php
$currentUser = \App\Core\Auth::user();
$currentRole = $currentUser['role'] ?? 'guest';
$roleEnum = \App\Enums\UserRole::tryFrom($currentRole);
$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = \App\Core\Request::basePath();
$currentPath = ($basePath !== '' && str_starts_with($rawUri, $basePath)) ? substr($rawUri, strlen($basePath)) : $rawUri;
$initial = $currentUser ? mb_substr($currentUser['name'], 0, 1, 'UTF-8') : '?';
?>
<aside class="sidebar" aria-label="เมนูหลัก">
    <a href="<?= e(url('/')) ?>" class="sidebar-brand">
        <div class="brand-mark">
            <?= svg_icon('wrench', 'icon') ?>
        </div>
        <div>
            <div class="brand-title">OpsDeck</div>
            <div class="brand-sub">IT &amp; Facility Helpdesk</div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <?php if ($currentRole === 'user'): ?>
            <div class="nav-section-label">ผู้แจ้งซ่อม</div>
            <a href="<?= e(url('/dashboard')) ?>" class="nav-link <?= $currentPath === '/dashboard' ? 'active' : '' ?>">
                <?= svg_icon('clipboard', 'icon') ?>
                <span>งานแจ้งซ่อมของฉัน</span>
            </a>
            <a href="<?= e(url('/tickets/create')) ?>" class="nav-link <?= str_starts_with($currentPath, '/tickets/create') ? 'active' : '' ?>">
                <?= svg_icon('plus-circle', 'icon') ?>
                <span>เปิดใบแจ้งซ่อมใหม่</span>
            </a>
        <?php elseif ($currentRole === 'technician'): ?>
            <div class="nav-section-label">ช่างเทคนิค</div>
            <a href="<?= e(url('/technician/dashboard')) ?>" class="nav-link <?= str_starts_with($currentPath, '/technician') ? 'active' : '' ?>">
                <?= svg_icon('wrench', 'icon') ?>
                <span>คิวงานซ่อมของฉัน</span>
            </a>
        <?php elseif ($currentRole === 'admin'): ?>
            <div class="nav-section-label">ศูนย์ควบคุม</div>
            <a href="<?= e(url('/admin/dashboard')) ?>" class="nav-link <?= $currentPath === '/admin/dashboard' ? 'active' : '' ?>">
                <?= svg_icon('chart-bar', 'icon') ?>
                <span>ภาพรวมและ SLA</span>
            </a>
            <a href="<?= e(url('/admin/tickets')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/tickets') ? 'active' : '' ?>">
                <?= svg_icon('ticket', 'icon') ?>
                <span>จ่ายงานและติดตาม</span>
            </a>
            <a href="<?= e(url('/admin/parts-requests')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/parts-requests') ? 'active' : '' ?>">
                <?= svg_icon('package', 'icon') ?>
                <span>อนุมัติเบิกอะไหล่</span>
            </a>
            <div class="nav-section-label">จัดการระบบ</div>
            <a href="<?= e(url('/admin/inventory')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/inventory') ? 'active' : '' ?>">
                <?= svg_icon('sliders', 'icon') ?>
                <span>คลังอะไหล่</span>
            </a>
            <a href="<?= e(url('/admin/categories')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/categories') ? 'active' : '' ?>">
                <?= svg_icon('tag', 'icon') ?>
                <span>หมวดหมู่ปัญหา</span>
            </a>
            <a href="<?= e(url('/admin/users')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/users') ? 'active' : '' ?>">
                <?= svg_icon('users', 'icon') ?>
                <span>ผู้ใช้งาน</span>
            </a>
            <a href="<?= e(url('/admin/mail-logs')) ?>" class="nav-link <?= str_starts_with($currentPath, '/admin/mail-logs') ? 'active' : '' ?>">
                <?= svg_icon('mail', 'icon') ?>
                <span>ประวัติอีเมล</span>
            </a>
        <?php endif; ?>

        <div class="nav-section-label">บัญชี</div>
        <a href="<?= e(url('/profile')) ?>" class="nav-link <?= str_starts_with($currentPath, '/profile') ? 'active' : '' ?>">
            <?= svg_icon('user', 'icon') ?>
            <span>โปรไฟล์และรหัสผ่าน</span>
        </a>
    </nav>

    <?php if ($currentUser): ?>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar"><?= e($initial) ?></div>
            <div class="sidebar-user-meta">
                <div class="sidebar-user-name"><?= e($currentUser['name']) ?></div>
                <div class="sidebar-user-role"><?= e($roleEnum ? $roleEnum->label() : $currentRole) ?></div>
            </div>
        </div>
        <form action="<?= e(url('/logout')) ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout-btn">
                <?= svg_icon('logout', 'icon icon-sm') ?>
                <span>ออกจากระบบ</span>
            </button>
        </form>
    </div>
    <?php endif; ?>
</aside>
