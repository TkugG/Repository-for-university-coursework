<?php
$flash = $flash ?? \App\Core\Response::getFlash();
if ($flash):
    $type = $flash['type'] ?? 'info';
    $message = $flash['message'] ?? '';
    [$alertClass, $iconName] = match ($type) {
        'success' => ['alert--success', 'check-circle'],
        'error' => ['alert--error', 'alert-triangle'],
        'warning' => ['alert--warning', 'alert-triangle'],
        default => ['alert--info', 'ticket'],
    };
?>
<div id="flash-alert" class="alert <?= e($alertClass) ?>" role="alert">
    <div class="alert-inner">
        <?= svg_icon($iconName, 'icon') ?>
        <span><?= e($message) ?></span>
    </div>
    <button type="button" class="alert-close" data-dismiss-alert aria-label="ปิดการแจ้งเตือน">&times;</button>
</div>
<?php endif; ?>
