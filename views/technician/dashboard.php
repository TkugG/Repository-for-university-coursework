<?php
$techActiveCount = ($counts['assigned'] ?? 0) + ($counts['en_route'] ?? 0) + ($counts['in_progress'] ?? 0);
?>
<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">คิวงานช่างเทคนิค</h1>
            <p class="page-subtitle">จัดลำดับตามสถานะ SLA และความเร่งด่วน</p>
        </div>
        <span class="chip-badge mono">งานที่ต้องปฏิบัติ: <?= $techActiveCount + ($counts['waiting_parts'] ?? 0) ?> งาน</span>
    </div>

    <!-- KPI Row -->
    <section class="grid-kpi-4" aria-label="สรุปงานของช่าง">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">งานที่ได้รับมอบหมาย</span>
                <span class="kpi-icon"><?= svg_icon('ticket', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value"><?= (int) ($counts['total'] ?? 0) ?></p>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">กำลังดำเนินการ</span>
                <span class="kpi-icon kpi-icon--accent"><?= svg_icon('wrench', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--accent"><?= ($counts['en_route'] ?? 0) + ($counts['in_progress'] ?? 0) ?></p>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">รออะไหล่</span>
                <span class="kpi-icon kpi-icon--warning"><?= svg_icon('package', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--warning"><?= (int) ($counts['waiting_parts'] ?? 0) ?></p>
        </div>
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">เกินกำหนด SLA</span>
                <span class="kpi-icon kpi-icon--danger"><?= svg_icon('alert-triangle', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--danger"><?= (int) ($counts['overdue'] ?? 0) ?></p>
        </div>
    </section>

    <!-- Filter & Search -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">รายการงานทั้งหมด</h2>
                <p class="card-subtitle">แสดง <span class="tabular" data-filter-count="tech-jobs"><?= count($jobs) ?></span> จาก <?= count($jobs) ?> งาน</p>
            </div>
            <div class="search-box">
                <span class="search-icon"><?= svg_icon('search', 'icon icon-sm') ?></span>
                <input type="text" data-filter-search="tech-jobs" placeholder="ค้นหาชื่องาน อาคาร หรือรหัส...">
            </div>
        </div>
        <div class="card-body">
            <div class="filter-tabs" data-filter-group="tech-jobs" role="tablist">
                <button type="button" class="filter-tab active" data-filter="all">ทั้งหมด <span class="filter-count"><?= count($jobs) ?></span></button>
                <button type="button" class="filter-tab" data-filter="tech_active">กำลังดำเนินการ <span class="filter-count"><?= $techActiveCount ?></span></button>
                <button type="button" class="filter-tab" data-filter="waiting_parts">รออะไหล่ <span class="filter-count"><?= (int) ($counts['waiting_parts'] ?? 0) ?></span></button>
                <button type="button" class="filter-tab" data-filter="overdue">เกินเวลา SLA <span class="filter-count"><?= (int) ($counts['overdue'] ?? 0) ?></span></button>
                <button type="button" class="filter-tab" data-filter="resolved">ส่งมอบแล้ว <span class="filter-count"><?= (int) ($counts['resolved'] ?? 0) ?></span></button>
            </div>
        </div>
    </div>

    <!-- Job Cards -->
    <?php if (empty($jobs)): ?>
        <div class="card">
            <div class="empty-state">
                <p class="empty-state-title">ไม่มีงานซ่อมในคิวของคุณ</p>
                <p class="empty-state-text">เมื่อหัวหน้างานมอบหมายงานใหม่ รายการจะแสดงที่นี่</p>
            </div>
        </div>
    <?php else: ?>
        <div class="job-grid">
            <?php foreach ($jobs as $job):
                $statusEnum = \App\Enums\TicketStatus::tryFrom($job['status']);
                $priorityEnum = \App\Enums\TicketPriority::tryFrom($job['priority']);
                $isOverdue = !empty($job['is_overdue']);
                $searchBlob = '#' . $job['id'] . ' ' . $job['title'] . ' ' . $job['location'] . ' ' . ($job['category_name'] ?? '');
            ?>
            <article class="job-card <?= $isOverdue ? 'is-overdue' : '' ?>"
                     data-filter-item="tech-jobs"
                     data-status="<?= e($job['status']) ?>"
                     data-overdue="<?= $isOverdue ? '1' : '0' ?>"
                     data-search="<?= e($searchBlob) ?>">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="chip-badge mono">#<?= (int) $job['id'] ?></span>
                        <span class="<?= e($priorityEnum ? $priorityEnum->badgeClass() : 'priority-pill') ?>">
                            <?= e($priorityEnum ? $priorityEnum->label() : $job['priority']) ?>
                        </span>
                        <?php if ($isOverdue): ?>
                            <span class="overdue-badge">เกิน SLA</span>
                        <?php endif; ?>
                    </div>
                    <span class="<?= e($statusEnum ? $statusEnum->badgeClass() : 'status-badge') ?>">
                        <span class="status-dot <?= e($statusEnum ? $statusEnum->dotColor() : '') ?>"></span>
                        <?= e($statusEnum ? $statusEnum->shortLabel() : $job['status']) ?>
                    </span>
                </div>

                <div>
                    <a href="<?= e(url('/technician/jobs/' . $job['id'])) ?>" class="table-title-link" style="font-size: 16px;">
                        <?= e($job['title']) ?>
                    </a>
                    <div class="table-sub" style="margin-top: 4px;"><?= e($job['location']) ?> &bull; <?= e($job['category_name'] ?? '-') ?></div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 12px; border-top: 1px solid var(--border); margin-top: auto;">
                    <span class="form-hint tabular">
                        SLA: <?= !empty($job['sla_due_at']) ? e(date('d/m/Y H:i', strtotime($job['sla_due_at']))) : '-' ?>
                    </span>
                    <a href="<?= e(url('/technician/jobs/' . $job['id'])) ?>" class="btn btn-primary btn-sm">เปิดจัดการงาน</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
