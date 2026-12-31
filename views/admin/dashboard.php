<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">ภาพรวมระบบและติดตาม SLA</h1>
            <p class="page-subtitle">วิเคราะห์ปริมาณใบงาน อัตราตามกำหนด SLA เวลาซ่อมเฉลี่ย และคะแนนความพึงพอใจ</p>
        </div>
        <div class="header-actions">
            <a href="<?= e(url('/admin/tickets?status=pending_approval')) ?>" class="btn btn-warning">
                รออนุมัติ (<?= (int) ($counts['pending_approval'] ?? 0) ?>)
            </a>
            <a href="<?= e(url('/admin/parts-requests')) ?>" class="btn btn-primary">
                คำขอเบิกอะไหล่ (<?= (int) $pendingPartsCount ?>)
            </a>
        </div>
    </div>

    <!-- KPI Grid -->
    <section class="grid-kpi-4" aria-label="ตัวชี้วัดหลัก">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">ใบงานทั้งหมด</span>
                <span class="kpi-icon"><?= svg_icon('ticket', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value"><?= (int) ($counts['total'] ?? 0) ?></p>
            <span class="kpi-meta"><?= (int) ($counts['pending_approval'] ?? 0) ?> รออนุมัติ &bull; <?= (int) ($counts['in_progress'] ?? 0) ?> กำลังซ่อม</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">อัตราตามกำหนด SLA</span>
                <span class="kpi-icon kpi-icon--accent"><?= svg_icon('check-circle', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--success"><?= e((string) $slaRate) ?>%</p>
            <span class="kpi-meta" style="<?= ($counts['overdue'] ?? 0) > 0 ? 'color: var(--danger); font-weight: 600;' : '' ?>">
                <?= ($counts['overdue'] ?? 0) > 0 ? 'เกินกำหนด SLA: ' . (int) $counts['overdue'] . ' งาน' : 'ทุกงานอยู่ในเกณฑ์ SLA' ?>
            </span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">เวลาซ่อมเฉลี่ย (MTTR)</span>
                <span class="kpi-icon"><?= svg_icon('clock', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value"><?= e((string) $mttrHours) ?> <span style="font-size: 16px; font-weight: 500; color: var(--ink-soft);">ชม.</span></p>
            <span class="kpi-meta">คำนวณจากเวลาเปิดงานถึงซ่อมเสร็จ</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">ความพึงพอใจ (CSAT)</span>
                <span class="kpi-icon kpi-icon--warning"><?= svg_icon('star', 'icon icon-sm') ?></span>
            </div>
            <p class="kpi-value kpi-value--warning"><?= e((string) ($avgRating ?: '0.0')) ?> <span style="font-size: 16px; font-weight: 500; color: var(--ink-soft);">/ 5.0</span></p>
            <span class="kpi-meta">คะแนนเฉลี่ยจากการตรวจรับงาน</span>
        </div>
    </section>

    <!-- Overdue Alert -->
    <?php if (!empty($overdueTickets)): ?>
    <section class="card" style="border-color: var(--danger-border); background-color: var(--danger-soft);">
        <div class="card-header" style="background-color: transparent; border-bottom-color: var(--danger-border);">
            <h2 class="card-title" style="color: var(--danger);">
                <?= svg_icon('alert-triangle', 'icon icon-sm') ?>
                <span>รายการที่เกินกำหนด SLA</span>
            </h2>
            <a href="<?= e(url('/admin/tickets?sla_filter=overdue')) ?>" class="btn btn-danger-soft btn-sm">ดูทั้งหมด</a>
        </div>
        <div class="card-body">
            <div class="grid-2" style="gap: 12px;">
                <?php foreach ($overdueTickets as $ot): ?>
                <a href="<?= e(url('/tickets/' . $ot['id'])) ?>" style="display: block; padding: 12px 16px; border-radius: var(--radius-inner); background: #fff; border: 1px solid var(--danger-border); color: var(--ink);">
                    <div style="font-weight: 600;"><span class="mono">#<?= (int) $ot['id'] ?></span> <?= e($ot['title']) ?></div>
                    <div class="table-sub">ผู้ดูแล: <?= e($ot['technician_name'] ?: 'ยังไม่ได้จ่ายงาน') ?> &bull; SLA: <?= e(date('d/m/Y H:i', strtotime($ot['sla_due_at']))) ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Charts -->
    <section class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">สัดส่วนใบงานตามหมวดหมู่</h2>
            </div>
            <div class="card-body">
                <div class="chart-box">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">ภาระงานของช่างเทคนิค</h2>
            </div>
            <div class="card-body">
                <div class="chart-box">
                    <canvas id="techChart"></canvas>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const catData = <?= json_encode($categoryDist, JSON_UNESCAPED_UNICODE) ?>;
    const techData = <?= json_encode($techPerf, JSON_UNESCAPED_UNICODE) ?>;

    const catCtx = document.getElementById('categoryChart');
    if (catCtx && typeof Chart !== 'undefined') {
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: catData.map(c => c.name),
                datasets: [{
                    data: catData.map(c => Number(c.ticket_count)),
                    backgroundColor: ['#0d9488', '#0f172a', '#2563eb', '#d97706', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'IBM Plex Sans Thai', size: 12 } } }
                }
            }
        });
    }

    const techCtx = document.getElementById('techChart');
    if (techCtx && typeof Chart !== 'undefined') {
        new Chart(techCtx, {
            type: 'bar',
            data: {
                labels: techData.map(t => t.name),
                datasets: [
                    {
                        label: 'ปิดงานแล้ว',
                        data: techData.map(t => Number(t.closed_count || 0)),
                        backgroundColor: '#0d9488',
                        borderRadius: 6
                    },
                    {
                        label: 'งานกำลังดำเนินการ',
                        data: techData.map(t => Number(t.active_count || 0)),
                        backgroundColor: '#0f172a',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'IBM Plex Sans Thai', size: 12 } } }
                }
            }
        });
    }
});
</script>
