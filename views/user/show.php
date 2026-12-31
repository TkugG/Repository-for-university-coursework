<?php
$statusEnum = \App\Enums\TicketStatus::tryFrom($ticket['status']);
$priorityEnum = \App\Enums\TicketPriority::tryFrom($ticket['priority']);
$currentStep = $statusEnum ? $statusEnum->stepIndex() : 0;
$canCancel = $statusEnum && $statusEnum->canCancel() && ($user['role'] === 'admin' || (int) $ticket['user_id'] === (int) $user['id']);
$canEdit = $ticket['status'] === 'pending_approval' && ($user['role'] === 'admin' || (int) $ticket['user_id'] === (int) $user['id']);
$canReview = $ticket['status'] === 'resolved' && ($user['role'] === 'admin' || (int) $ticket['user_id'] === (int) $user['id']);
$backUrl = $user['role'] === 'admin' ? '/admin/tickets' : ($user['role'] === 'technician' ? '/technician/dashboard' : '/dashboard');
$steps = [
    1 => 'รออนุมัติ',
    2 => 'มอบหมายช่าง',
    3 => 'กำลังเดินทาง',
    4 => 'กำลังซ่อม',
    5 => 'รอตรวจรับ',
    6 => 'ปิดงานแล้ว',
];
?>
<div class="stack">
    <!-- Header -->
    <div class="page-header">
        <div class="page-header-left">
            <a href="<?= e(url($backUrl)) ?>" class="btn btn-secondary btn-icon" title="ย้อนกลับ" aria-label="ย้อนกลับ">
                <?= svg_icon('arrow-left', 'icon icon-sm') ?>
            </a>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                    <span class="chip-badge mono">#<?= (int) $ticket['id'] ?></span>
                    <span class="<?= e($priorityEnum ? $priorityEnum->badgeClass() : 'priority-pill') ?>">
                        ความเร่งด่วน: <?= e($priorityEnum ? $priorityEnum->label() : $ticket['priority']) ?>
                    </span>
                    <?php if (!empty($ticket['is_overdue'])): ?>
                        <span class="overdue-badge">เกินกำหนด SLA</span>
                    <?php endif; ?>
                </div>
                <h1 class="page-title"><?= e($ticket['title']) ?></h1>
                <p class="page-subtitle"><?= e($ticket['location']) ?> &bull; หมวดหมู่: <?= e($ticket['category_name'] ?? '-') ?></p>
            </div>
        </div>

        <div class="header-actions">
            <span class="<?= e($statusEnum ? $statusEnum->badgeClass() : 'status-badge') ?>">
                <span class="status-dot <?= e($statusEnum ? $statusEnum->dotColor() : '') ?>"></span>
                <?= e($statusEnum ? $statusEnum->label() : $ticket['status']) ?>
            </span>
            <?php if ($canEdit): ?>
                <a href="<?= e(url('/tickets/' . $ticket['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm">แก้ไขใบงาน</a>
            <?php endif; ?>
            <?php if ($canCancel): ?>
                <button type="button" class="btn btn-danger-soft btn-sm" data-modal-open="cancel-modal">ยกเลิกคำขอ</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stepper -->
    <?php if ($ticket['status'] !== 'cancelled'): ?>
    <div class="card">
        <div class="card-body">
            <div class="stepper">
                <?php foreach ($steps as $idx => $label):
                    $isDone = $idx < $currentStep || ($currentStep === 6 && $idx === 6);
                    $isCurrent = $idx === $currentStep && $currentStep < 6;
                ?>
                <div class="step-item <?= $isDone ? 'is-done' : ($isCurrent ? 'is-current' : '') ?>">
                    <div class="step-circle"><?= $isDone ? '✓' : $idx ?></div>
                    <span class="step-label"><?= e($label) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Resolution Action Banner -->
    <?php if ($canReview): ?>
    <div class="card" style="border-color: var(--accent-border); background-color: var(--accent-soft);">
        <div class="card-body" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
            <div>
                <h2 class="card-title" style="color: var(--accent-hover);">ช่างดำเนินการซ่อมเสร็จแล้ว กรุณาตรวจรับงาน</h2>
                <p class="card-subtitle" style="color: var(--ink-muted);">ยืนยันปิดงานพร้อมให้คะแนนความพึงพอใจ หรือส่งกลับหากปัญหายังไม่หาย</p>
            </div>
            <div class="header-actions">
                <button type="button" class="btn btn-danger-soft" data-modal-open="reject-repair-modal">ส่งกลับให้ตรวจสอบต่อ</button>
                <button type="button" class="btn btn-primary" data-modal-open="confirm-rate-modal">ยืนยันปิดงานและให้คะแนน</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid-detail">
        <!-- Left Column -->
        <div class="stack">
            <!-- Description -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">รายละเอียดปัญหา</h2>
                </div>
                <div class="card-body">
                    <p style="margin: 0; white-space: pre-wrap;"><?= e($ticket['description']) ?></p>
                </div>
            </div>

            <!-- Repair Log (when available) -->
            <?php if (!empty($repairLog)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">บันทึกผลการซ่อม</h2>
                    <span class="chip-badge mono">ใช้เวลา <?= e((string) $repairLog['actual_hours']) ?> ชม.</span>
                </div>
                <div class="card-body stack-sm">
                    <div>
                        <div class="form-label">สาเหตุที่แท้จริง</div>
                        <p style="margin: 4px 0 0;"><?= e($repairLog['root_cause']) ?></p>
                    </div>
                    <div>
                        <div class="form-label">วิธีการแก้ไข</div>
                        <p style="margin: 4px 0 0; white-space: pre-wrap;"><?= e($repairLog['solution_note']) ?></p>
                    </div>
                    <?php if (!empty($repairLog['proof_image_path'])): ?>
                    <div>
                        <div class="form-label" style="margin-bottom: 8px;">หลักฐานหลังการซ่อม</div>
                        <a href="<?= e(url('/' . ltrim($repairLog['proof_image_path'], '/'))) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">เปิดดูไฟล์แนบ</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Parts Used -->
            <?php if (!empty($partsUsed)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">รายการเบิกอะไหล่</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table" style="min-width: 480px;">
                        <thead>
                            <tr>
                                <th>รหัส</th>
                                <th>รายการอะไหล่</th>
                                <th class="text-right">จำนวน</th>
                                <th>สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($partsUsed as $pu): ?>
                            <tr>
                                <td class="mono"><?= e($pu['part_code']) ?></td>
                                <td><?= e($pu['part_name']) ?></td>
                                <td class="text-right tabular"><?= (int) $pu['quantity'] ?></td>
                                <td>
                                    <span class="chip-badge"><?= e($pu['status']) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rating Summary -->
            <?php if (!empty($rating)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ผลการประเมินความพึงพอใจ</h2>
                    <span class="chip-badge mono"><?= (int) $rating['score'] ?> / 5</span>
                </div>
                <div class="card-body">
                    <p style="margin: 0;"><?= e($rating['feedback'] ?: 'ไม่มีข้อเสนอแนะเพิ่มเติม') ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Comments -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">การสื่อสารและไฟล์แนบ</h2>
                </div>
                <div class="card-body stack-sm">
                    <?php if (empty($comments)): ?>
                        <p class="form-hint" style="margin: 0;">ยังไม่มีข้อความในใบงานนี้</p>
                    <?php else: ?>
                        <div class="comment-list">
                            <?php foreach ($comments as $c):
                                $isSelf = (int) $c['user_id'] === (int) $user['id'];
                            ?>
                            <div class="comment-item <?= $isSelf ? 'is-self' : '' ?>">
                                <div class="comment-head">
                                    <span class="comment-author"><?= e($c['user_name']) ?></span>
                                    <span class="comment-time"><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span>
                                </div>
                                <div class="comment-body"><?= e($c['body']) ?></div>
                                <?php if (!empty($c['image_path'])): ?>
                                    <div style="margin-top: 8px;">
                                        <a href="<?= e(url('/' . ltrim($c['image_path'], '/'))) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">ดูไฟล์แนบ</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= e(url('/tickets/' . $ticket['id'] . '/comments')) ?>" method="POST" enctype="multipart/form-data" class="form-stack" style="padding-top: 12px; border-top: 1px solid var(--border);">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="comment-body" class="form-label">ส่งข้อความเพิ่มเติม</label>
                            <textarea id="comment-body" name="body" rows="2" placeholder="พิมพ์ข้อความถึงช่างหรือเจ้าหน้าที่..." class="form-control"></textarea>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" class="form-hint">
                            <button type="submit" class="btn btn-primary btn-sm">ส่งข้อความ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="stack">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ข้อมูลใบงาน</h2>
                </div>
                <div class="card-body">
                    <dl class="meta-list">
                        <div class="meta-row">
                            <dt>ผู้แจ้งซ่อม</dt>
                            <dd><?= e($ticket['user_name']) ?></dd>
                        </div>
                        <div class="meta-row">
                            <dt>ช่างผู้ดูแล</dt>
                            <dd><?= e($ticket['technician_name'] ?: 'รอจ่ายงาน') ?></dd>
                        </div>
                        <div class="meta-row">
                            <dt>วันที่เปิดงาน</dt>
                            <dd class="tabular"><?= e(date('d/m/Y H:i', strtotime($ticket['created_at']))) ?></dd>
                        </div>
                        <div class="meta-row">
                            <dt>กำหนด SLA</dt>
                            <dd class="tabular" style="<?= !empty($ticket['is_overdue']) ? 'color: var(--danger);' : '' ?>">
                                <?= !empty($ticket['sla_due_at']) ? e(date('d/m/Y H:i', strtotime($ticket['sla_due_at']))) : '-' ?>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ไทม์ไลน์สถานะ</h2>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($logs as $log): ?>
                        <div class="timeline-item">
                            <div class="timeline-note"><?= e($log['note'] ?: $log['to_status']) ?></div>
                            <div class="timeline-meta">
                                <?= e($log['changed_by_name']) ?> &bull; <span class="tabular"><?= e(date('d/m/Y H:i', strtotime($log['created_at']))) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Confirm & Rate -->
<?php if ($canReview): ?>
<div id="confirm-rate-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">ยืนยันปิดงานและประเมินความพึงพอใจ</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/tickets/' . $ticket['id'] . '/confirm')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" id="rating-score-input" name="score" value="5">
                <div class="form-group">
                    <label class="form-label">คะแนนความพึงพอใจ</label>
                    <div class="rating-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <button type="button" class="star-btn" data-star-value="<?= $s ?>" aria-label="<?= $s ?> ดาว">★</button>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="rate-feedback" class="form-label">ข้อเสนอแนะ (ไม่บังคับ)</label>
                    <textarea id="rate-feedback" name="feedback" rows="3" placeholder="ความคิดเห็นเพิ่มเติมเกี่ยวกับการบริการ..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">ยืนยันปิดงาน</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="reject-repair-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">แจ้งปัญหาซ่อมยังไม่เรียบร้อย</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/tickets/' . $ticket['id'] . '/reject')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="reject-repair-reason" class="form-label">ระบุอาการที่ยังพบปัญหา <span class="required-mark">*</span></label>
                    <textarea id="reject-repair-reason" name="reason" rows="3" required placeholder="อธิบายสิ่งที่ยังต้องให้ช่างเข้ามาแก้ไข..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-danger">ส่งกลับให้ช่าง</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Cancel Ticket -->
<?php if ($canCancel): ?>
<div id="cancel-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">ยืนยันยกเลิกใบแจ้งซ่อม #<?= (int) $ticket['id'] ?></h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/tickets/' . $ticket['id'] . '/cancel')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="cancel-reason" class="form-label">เหตุผลในการยกเลิก <span class="required-mark">*</span></label>
                    <textarea id="cancel-reason" name="reason" rows="3" required placeholder="ระบุเหตุผลในการยกเลิกคำขอ..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ปิด</button>
                    <button type="submit" class="btn btn-danger">ยืนยันยกเลิก</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
