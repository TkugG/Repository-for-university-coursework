<?php
$statusEnum = \App\Enums\TicketStatus::tryFrom($ticket['status']);
$priorityEnum = \App\Enums\TicketPriority::tryFrom($ticket['priority']);
$isOverdue = !empty($ticket['is_overdue']);
?>
<div class="stack">
    <div class="page-header">
        <div class="page-header-left">
            <a href="<?= e(url('/technician/dashboard')) ?>" class="btn btn-secondary btn-icon" title="กลับคิวงาน" aria-label="กลับคิวงาน">
                <?= svg_icon('arrow-left', 'icon icon-sm') ?>
            </a>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                    <span class="chip-badge mono">#<?= (int) $ticket['id'] ?></span>
                    <span class="<?= e($priorityEnum ? $priorityEnum->badgeClass() : 'priority-pill') ?>">
                        <?= e($priorityEnum ? $priorityEnum->label() : $ticket['priority']) ?>
                    </span>
                    <?php if ($isOverdue): ?>
                        <span class="overdue-badge">เกิน SLA</span>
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

            <?php if ($ticket['status'] === 'assigned'): ?>
                <form action="<?= e(url('/technician/jobs/' . $ticket['id'] . '/en-route')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm">กำลังเดินทาง</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($ticket['status'], ['assigned', 'en_route', 'waiting_parts'], true)): ?>
                <form action="<?= e(url('/technician/jobs/' . $ticket['id'] . '/start')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm">เริ่มลงมือซ่อม</button>
                </form>
            <?php endif; ?>

            <?php if ($ticket['status'] === 'in_progress'): ?>
                <button type="button" class="btn btn-warning btn-sm" data-modal-open="part-modal">ขอเบิกอะไหล่</button>
                <button type="button" class="btn btn-primary btn-sm" data-modal-open="close-job-modal">บันทึกผล &amp; ส่งมอบงาน</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-detail">
        <div class="stack">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">รายละเอียดปัญหาจากผู้แจ้ง</h2>
                </div>
                <div class="card-body">
                    <p style="margin: 0; white-space: pre-wrap;"><?= e($ticket['description']) ?></p>
                </div>
            </div>

            <?php if (!empty($repairLog)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">บันทึกผลการซ่อมล่าสุด</h2>
                    <span class="chip-badge mono"><?= e((string) $repairLog['actual_hours']) ?> ชม.</span>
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
                </div>
            </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">รายการอะไหล่ที่ขอเบิก</h2>
                </div>
                <?php if (empty($partsUsed)): ?>
                    <div class="card-body">
                        <p class="form-hint" style="margin: 0;">ยังไม่มีรายการเบิกอะไหล่ในใบงานนี้</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table" style="min-width: 480px;">
                            <thead>
                                <tr>
                                    <th>รหัส</th>
                                    <th>รายการ</th>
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
                                    <td><span class="chip-badge"><?= e($pu['status']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ข้อความและการสื่อสาร</h2>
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

                    <form action="<?= e(url('/technician/jobs/' . $ticket['id'] . '/comments')) ?>" method="POST" enctype="multipart/form-data" class="form-stack" style="padding-top: 12px; border-top: 1px solid var(--border);">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="tech-comment" class="form-label">ส่งอัปเดตถึงผู้แจ้ง</label>
                            <textarea id="tech-comment" name="body" rows="2" placeholder="แจ้งความคืบหน้าหรือสอบถามรายละเอียดเพิ่มเติม..." class="form-control"></textarea>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" class="form-hint">
                            <button type="submit" class="btn btn-primary btn-sm">ส่งข้อความ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ข้อมูลผู้แจ้งและ SLA</h2>
                </div>
                <div class="card-body">
                    <dl class="meta-list">
                        <div class="meta-row"><dt>ผู้แจ้ง</dt><dd><?= e($ticket['user_name']) ?></dd></div>
                        <div class="meta-row"><dt>อีเมล</dt><dd class="mono"><?= e($ticket['user_email']) ?></dd></div>
                        <div class="meta-row"><dt>กำหนด SLA</dt><dd class="tabular" style="<?= $isOverdue ? 'color: var(--danger);' : '' ?>"><?= !empty($ticket['sla_due_at']) ? e(date('d/m/Y H:i', strtotime($ticket['sla_due_at']))) : '-' ?></dd></div>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">ไทม์ไลน์การดำเนินงาน</h2>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($logs as $log): ?>
                        <div class="timeline-item">
                            <div class="timeline-note"><?= e($log['note'] ?: $log['to_status']) ?></div>
                            <div class="timeline-meta"><?= e($log['changed_by_name']) ?> &bull; <span class="tabular"><?= e(date('d/m/Y H:i', strtotime($log['created_at']))) ?></span></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Request Part -->
<?php if ($ticket['status'] === 'in_progress'): ?>
<div id="part-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">ขอเบิกอะไหล่จากคลัง</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/technician/jobs/' . $ticket['id'] . '/request-part')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="part-select" class="form-label">เลือกอะไหล่ <span class="required-mark">*</span></label>
                    <select id="part-select" name="part_id" required class="form-control">
                        <option value="">-- เลือกอะไหล่ --</option>
                        <?php foreach ($spareParts as $sp): ?>
                            <option value="<?= (int) $sp['id'] ?>"><?= e($sp['part_code'] . ' — ' . $sp['name']) ?> (คงเหลือ <?= (int) $sp['stock_quantity'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="part-qty" class="form-label">จำนวนที่ขอเบิก <span class="required-mark">*</span></label>
                    <input id="part-qty" type="number" name="quantity" min="1" max="1000" value="1" required class="form-control tabular">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">ส่งคำขอเบิกอะไหล่</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Close Job -->
<div id="close-job-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">บันทึกผลการซ่อมและส่งมอบงาน</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/technician/jobs/' . $ticket['id'] . '/close')) ?>" method="POST" enctype="multipart/form-data" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="root-cause" class="form-label">สาเหตุที่แท้จริง <span class="required-mark">*</span></label>
                    <textarea id="root-cause" name="root_cause" rows="2" required placeholder="ระบุสาเหตุของปัญหาที่ตรวจพบ..." class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label for="solution-note" class="form-label">วิธีการแก้ไข <span class="required-mark">*</span></label>
                    <textarea id="solution-note" name="solution_note" rows="3" required placeholder="ระบุรายละเอียดการซ่อมแซมและผลการทดสอบ..." class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label for="actual-hours" class="form-label">เวลาปฏิบัติงานจริง (ชั่วโมง) <span class="required-mark">*</span></label>
                    <input id="actual-hours" type="number" name="actual_hours" min="0.1" max="500" step="0.1" value="1.0" required class="form-control tabular">
                </div>
                <div class="form-group">
                    <label for="proof-photo" class="form-label">แนบรูปถ่ายหลังซ่อม (ไม่บังคับ)</label>
                    <input id="proof-photo" type="file" name="proof_photo" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" class="form-hint">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">ยืนยันส่งมอบงาน</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
