<?php
$activeCount = ($counts['pending_approval'] ?? 0) + ($counts['approved'] ?? 0) + ($counts['assigned'] ?? 0)
    + ($counts['en_route'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['waiting_parts'] ?? 0);
?>
<div class="stack">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1 class="page-title">งานแจ้งซ่อมของฉัน</h1>
            <p class="page-subtitle">ติดตามสถานะการซ่อม กำหนดเวลา SLA และยืนยันปิดงานเมื่อดำเนินการเสร็จสิ้น</p>
        </div>
        <div class="header-actions">
            <a href="<?= e(url('/tickets/create')) ?>" class="btn btn-primary">
                <?= svg_icon('plus-circle', 'icon icon-sm') ?>
                <span>เปิดใบแจ้งซ่อมใหม่</span>
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <section class="grid-kpi-3" aria-label="สรุปจำนวนใบแจ้งซ่อม">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">ใบแจ้งซ่อมทั้งหมด</span>
                <span class="kpi-icon"><?= svg_icon('ticket', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value"><?= (int) ($counts['total'] ?? 0) ?></p>
            <span class="kpi-meta">คำขอทั้งหมดในบัญชีของคุณ</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">กำลังดำเนินการ</span>
                <span class="kpi-icon kpi-icon--warning"><?= svg_icon('wrench', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--warning"><?= $activeCount ?></p>
            <span class="kpi-meta">รออนุมัติ <?= (int) ($counts['pending_approval'] ?? 0) ?> &bull; รออะไหล่ <?= (int) ($counts['waiting_parts'] ?? 0) ?></span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">ซ่อมเสร็จแล้ว รอตรวจรับ</span>
                <span class="kpi-icon kpi-icon--accent"><?= svg_icon('check-circle', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--accent"><?= (int) ($counts['resolved'] ?? 0) ?></p>
            <span class="kpi-meta">ปิดงานแล้ว <?= (int) ($counts['closed'] ?? 0) ?> รายการ</span>
        </div>
    </section>

    <!-- Tickets Table Card -->
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">รายการแจ้งซ่อม</h2>
                <p class="card-subtitle">แสดง <span class="tabular" data-filter-count="user-tickets"><?= count($tickets) ?></span> จาก <?= count($tickets) ?> รายการ</p>
            </div>
            <div class="search-box">
                <span class="search-icon"><?= svg_icon('search', 'icon icon-sm') ?></span>
                <input type="text" data-filter-search="user-tickets" placeholder="ค้นหาชื่อเรื่อง สถานที่ หรือรหัส...">
            </div>
        </div>

        <div class="card-body" style="padding-bottom: 12px; border-bottom: 1px solid var(--border);">
            <div class="filter-tabs" data-filter-group="user-tickets" role="tablist">
                <button type="button" class="filter-tab active" data-filter="all">ทั้งหมด <span class="filter-count"><?= count($tickets) ?></span></button>
                <button type="button" class="filter-tab" data-filter="active">กำลังดำเนินการ <span class="filter-count"><?= $activeCount ?></span></button>
                <button type="button" class="filter-tab" data-filter="pending_approval">รออนุมัติ <span class="filter-count"><?= (int) ($counts['pending_approval'] ?? 0) ?></span></button>
                <button type="button" class="filter-tab" data-filter="waiting_parts">รออะไหล่ <span class="filter-count"><?= (int) ($counts['waiting_parts'] ?? 0) ?></span></button>
                <button type="button" class="filter-tab" data-filter="resolved">รอตรวจรับ <span class="filter-count"><?= (int) ($counts['resolved'] ?? 0) ?></span></button>
                <button type="button" class="filter-tab" data-filter="closed">ปิดงานแล้ว <span class="filter-count"><?= (int) ($counts['closed'] ?? 0) ?></span></button>
            </div>
        </div>

        <?php if (empty($tickets)): ?>
            <div class="empty-state">
                <p class="empty-state-title">ยังไม่มีรายการแจ้งซ่อม</p>
                <p class="empty-state-text">เปิดใบแจ้งซ่อมแรกของคุณเพื่อเริ่มติดตามงาน</p>
                <a href="<?= e(url('/tickets/create')) ?>" class="btn btn-primary">เปิดใบแจ้งซ่อมใหม่</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>รหัส</th>
                            <th>หัวข้อปัญหาและสถานที่</th>
                            <th>หมวดหมู่</th>
                            <th>ความเร่งด่วน</th>
                            <th>สถานะ</th>
                            <th>ช่างผู้ดูแล</th>
                            <th class="text-right">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $t):
                            $statusEnum = \App\Enums\TicketStatus::tryFrom($t['status']);
                            $priorityEnum = \App\Enums\TicketPriority::tryFrom($t['priority']);
                            $searchBlob = '#' . $t['id'] . ' ' . $t['title'] . ' ' . $t['location'] . ' ' . ($t['category_name'] ?? '');
                        ?>
                        <tr data-filter-item="user-tickets"
                            data-status="<?= e($t['status']) ?>"
                            data-overdue="<?= !empty($t['is_overdue']) ? '1' : '0' ?>"
                            data-search="<?= e($searchBlob) ?>">
                            <td class="mono" style="font-weight: 600;">#<?= (int) $t['id'] ?></td>
                            <td>
                                <a href="<?= e(url('/tickets/' . $t['id'])) ?>" class="table-title-link"><?= e($t['title']) ?></a>
                                <div class="table-sub"><?= e($t['location']) ?></div>
                            </td>
                            <td><?= e($t['category_name'] ?? '-') ?></td>
                            <td>
                                <span class="<?= e($priorityEnum ? $priorityEnum->badgeClass() : 'priority-pill') ?>">
                                    <?= e($priorityEnum ? $priorityEnum->label() : $t['priority']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="<?= e($statusEnum ? $statusEnum->badgeClass() : 'status-badge') ?>">
                                    <span class="status-dot <?= e($statusEnum ? $statusEnum->dotColor() : '') ?>"></span>
                                    <?= e($statusEnum ? $statusEnum->shortLabel() : $t['status']) ?>
                                </span>
                            </td>
                            <td><?= e($t['technician_name'] ?: 'รอจ่ายงาน') ?></td>
                            <td class="text-right">
                                <div class="cell-actions">
                                    <?php if ($t['status'] === 'pending_approval'): ?>
                                        <a href="<?= e(url('/tickets/' . $t['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm">แก้ไข</a>
                                    <?php endif; ?>
                                    <a href="<?= e(url('/tickets/' . $t['id'])) ?>" class="btn btn-primary btn-sm">ติดตาม</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
