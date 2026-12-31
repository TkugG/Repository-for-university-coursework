<?php
$currentStatus = $filters['status'] ?? '';
$currentPriority = $filters['priority'] ?? '';
$currentTech = $filters['technician_id'] ?? '';
$currentCategory = $filters['category_id'] ?? '';
$currentSla = $filters['sla_filter'] ?? '';
$currentKeyword = $filters['keyword'] ?? '';
$isAll = ($currentStatus === '' && $currentTech === '' && $currentSla === '' && $currentPriority === '' && $currentCategory === '' && $currentKeyword === '');
?>
<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">จ่ายงานและติดตามใบซ่อม</h1>
            <p class="page-subtitle">คัดกรองคำขอ อนุมัติรับเรื่อง ปรับความเร่งด่วน และมอบหมายช่างเทคนิค</p>
        </div>
        <span class="chip-badge mono">พบ <?= count($tickets) ?> รายการ</span>
    </div>

    <!-- Quick Filter Tabs -->
    <div class="filter-tabs">
        <a href="<?= e(url('/admin/tickets')) ?>" class="filter-tab <?= $isAll ? 'active' : '' ?>">ทั้งหมด <span class="filter-count"><?= (int) ($counts['total'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?status=pending_approval')) ?>" class="filter-tab <?= $currentStatus === 'pending_approval' ? 'active' : '' ?>">รออนุมัติ <span class="filter-count"><?= (int) ($counts['pending_approval'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?technician_id=unassigned')) ?>" class="filter-tab <?= $currentTech === 'unassigned' ? 'active' : '' ?>">รอจ่ายงาน <span class="filter-count"><?= (int) $unassignedCount ?></span></a>
        <a href="<?= e(url('/admin/tickets?status=in_progress')) ?>" class="filter-tab <?= $currentStatus === 'in_progress' ? 'active' : '' ?>">กำลังซ่อม <span class="filter-count"><?= (int) ($counts['in_progress'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?status=waiting_parts')) ?>" class="filter-tab <?= $currentStatus === 'waiting_parts' ? 'active' : '' ?>">รออะไหล่ <span class="filter-count"><?= (int) ($counts['waiting_parts'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?status=resolved')) ?>" class="filter-tab <?= $currentStatus === 'resolved' ? 'active' : '' ?>">รอตรวจรับ <span class="filter-count"><?= (int) ($counts['resolved'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?status=closed')) ?>" class="filter-tab <?= $currentStatus === 'closed' ? 'active' : '' ?>">ปิดงานแล้ว <span class="filter-count"><?= (int) ($counts['closed'] ?? 0) ?></span></a>
        <a href="<?= e(url('/admin/tickets?sla_filter=overdue')) ?>" class="filter-tab <?= $currentSla === 'overdue' ? 'active' : '' ?>">เกิน SLA <span class="filter-count"><?= (int) ($counts['overdue'] ?? 0) ?></span></a>
    </div>

    <!-- Search & Advanced Filter -->
    <div class="card">
        <div class="card-body">
            <form action="<?= e(url('/admin/tickets')) ?>" method="GET" class="form-stack">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="kw" class="form-label">คำค้นหา</label>
                        <input id="kw" type="text" name="keyword" value="<?= e($currentKeyword) ?>" placeholder="หัวข้อ สถานที่ รายละเอียด หรือชื่อผู้แจ้ง..." class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="cat-filter" class="form-label">หมวดหมู่</label>
                        <select id="cat-filter" name="category_id" class="form-control">
                            <option value="">ทุกหมวดหมู่</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (string) $currentCategory === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="prio-filter" class="form-label">ความเร่งด่วน</label>
                        <select id="prio-filter" name="priority" class="form-control">
                            <option value="">ทุกระดับ</option>
                            <option value="urgent" <?= $currentPriority === 'urgent' ? 'selected' : '' ?>>ด่วนที่สุด</option>
                            <option value="high" <?= $currentPriority === 'high' ? 'selected' : '' ?>>สูง</option>
                            <option value="normal" <?= $currentPriority === 'normal' ? 'selected' : '' ?>>ปกติ</option>
                            <option value="low" <?= $currentPriority === 'low' ? 'selected' : '' ?>>ต่ำ</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="tech-filter" class="form-label">ช่างผู้รับผิดชอบ</label>
                        <select id="tech-filter" name="technician_id" class="form-control">
                            <option value="">ทั้งหมด</option>
                            <option value="unassigned" <?= $currentTech === 'unassigned' ? 'selected' : '' ?>>ยังไม่ได้จ่ายงาน</option>
                            <?php foreach ($technicians as $tech): ?>
                                <option value="<?= (int) $tech['id'] ?>" <?= (string) $currentTech === (string) $tech['id'] ? 'selected' : '' ?>><?= e($tech['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-actions" style="border-top: none; padding-top: 0;">
                    <a href="<?= e(url('/admin/tickets')) ?>" class="btn btn-secondary btn-sm">ล้างตัวกรอง</a>
                    <button type="submit" class="btn btn-primary btn-sm">กรองข้อมูล</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Master Table -->
    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัส</th>
                        <th>หัวข้อปัญหา / ผู้แจ้ง</th>
                        <th>ความเร่งด่วน</th>
                        <th>สถานะ</th>
                        <th>ช่างผู้ดูแล</th>
                        <th class="text-right">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                        <tr>
                            <td colspan="6" class="empty-state">ไม่พบใบงานที่ตรงกับเงื่อนไขการค้นหา</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $t):
                            $statusEnum = \App\Enums\TicketStatus::tryFrom($t['status']);
                            $priorityEnum = \App\Enums\TicketPriority::tryFrom($t['priority']);
                        ?>
                        <tr>
                            <td class="mono" style="font-weight: 600;">#<?= (int) $t['id'] ?></td>
                            <td>
                                <a href="<?= e(url('/tickets/' . $t['id'])) ?>" class="table-title-link"><?= e($t['title']) ?></a>
                                <div class="table-sub"><?= e($t['user_name']) ?> &bull; <?= e($t['location']) ?></div>
                            </td>
                            <td>
                                <span class="<?= e($priorityEnum ? $priorityEnum->badgeClass() : 'priority-pill') ?>">
                                    <?= e($priorityEnum ? $priorityEnum->label() : $t['priority']) ?>
                                </span>
                                <?php if (!empty($t['is_overdue'])): ?>
                                    <div style="margin-top: 4px;"><span class="overdue-badge">เกิน SLA</span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="<?= e($statusEnum ? $statusEnum->badgeClass() : 'status-badge') ?>">
                                    <span class="status-dot <?= e($statusEnum ? $statusEnum->dotColor() : '') ?>"></span>
                                    <?= e($statusEnum ? $statusEnum->shortLabel() : $t['status']) ?>
                                </span>
                            </td>
                            <td><?= e($t['technician_name'] ?: 'ยังไม่ได้จ่ายงาน') ?></td>
                            <td class="text-right">
                                <div class="cell-actions">
                                    <?php if ($t['status'] === 'pending_approval'): ?>
                                        <form action="<?= e(url('/admin/tickets/' . $t['id'] . '/approve')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-sm">อนุมัติ</button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-danger-soft btn-sm"
                                                data-reject-ticket
                                                data-ticket-id="<?= (int) $t['id'] ?>"
                                                data-action-url="<?= e(url('/admin/tickets/' . $t['id'] . '/reject')) ?>">
                                            ปฏิเสธ
                                        </button>
                                    <?php endif; ?>

                                    <?php if (in_array($t['status'], ['pending_approval', 'approved', 'assigned'], true)): ?>
                                        <button type="button"
                                                class="btn btn-secondary btn-sm"
                                                data-assign-ticket
                                                data-ticket-id="<?= (int) $t['id'] ?>"
                                                data-ticket-title="<?= e($t['title']) ?>"
                                                data-tech-id="<?= e((string) ($t['technician_id'] ?? '')) ?>"
                                                data-priority="<?= e($t['priority']) ?>"
                                                data-action-url="<?= e(url('/admin/tickets/' . $t['id'] . '/assign')) ?>">
                                            จ่ายงาน
                                        </button>
                                    <?php endif; ?>

                                    <a href="<?= e(url('/tickets/' . $t['id'])) ?>" class="btn btn-secondary btn-sm">ดู</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Assign Ticket -->
<div id="assign-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">จ่ายงานให้ช่างเทคนิค</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <p id="assign-ticket-title" class="page-subtitle" style="margin: 0 0 16px; font-weight: 600;"></p>
            <form id="assign-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="assign-tech-id" class="form-label">เลือกช่างเทคนิค <span class="required-mark">*</span></label>
                    <select id="assign-tech-id" name="technician_id" required class="form-control">
                        <option value="">-- เลือกช่างเทคนิค --</option>
                        <?php foreach ($technicians as $tech): ?>
                            <option value="<?= (int) $tech['id'] ?>"><?= e($tech['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="assign-priority" class="form-label">ระดับความเร่งด่วน (คำนวณ SLA ใหม่)</label>
                    <select id="assign-priority" name="priority" class="form-control">
                        <option value="low">ต่ำ (48 ชม.)</option>
                        <option value="normal">ปกติ (24 ชม.)</option>
                        <option value="high">สูง (8 ชม.)</option>
                        <option value="urgent">ด่วนที่สุด (4 ชม.)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="assign-note" class="form-label">หมายเหตุถึงช่าง</label>
                    <textarea id="assign-note" name="note" rows="2" placeholder="รายละเอียดเพิ่มเติม..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">ยืนยันจ่ายงาน</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Reject Ticket -->
<div id="reject-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">ปฏิเสธคำขอใบงาน <span id="reject-ticket-label" class="mono"></span></h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form id="reject-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="reject-reason" class="form-label">เหตุผลที่ไม่อนุมัติ <span class="required-mark">*</span></label>
                    <textarea id="reject-reason" name="reason" rows="3" required placeholder="ระบุเหตุผลที่ชัดเจน..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-danger">ยืนยันปฏิเสธ</button>
                </div>
            </form>
        </div>
    </div>
</div>
