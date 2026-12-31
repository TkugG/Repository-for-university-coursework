<?php
$currentUser = \App\Core\Auth::user();
$currentRole = $currentUser['role'] ?? 'guest';
$roleEnum = \App\Enums\UserRole::tryFrom($currentRole);
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" data-sidebar-toggle aria-label="เปิดเมนูนำทาง">
            <svg class="icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
        <h2 class="topbar-title"><?= e($pageHeading ?? $title ?? 'OpsDeck Helpdesk') ?></h2>
    </div>

    <div class="topbar-right">
        <?php if ($currentUser): ?>
            <span class="topbar-role-hide <?= e($roleEnum ? $roleEnum->badgeClass() : 'role-pill') ?>">
                <?= e($roleEnum ? $roleEnum->label() : $currentRole) ?>
            </span>
            <a href="<?= e(url('/profile')) ?>" class="btn btn-secondary btn-sm">
                <?= svg_icon('user', 'icon icon-sm') ?>
                <span class="topbar-role-hide"><?= e($currentUser['name']) ?></span>
            </a>
        <?php endif; ?>
    </div>
</header>
