<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">อนุมัติการเบิกอะไหล่</h1>
            <p class="page-subtitle">ตรวจสอบสต็อกคงเหลือก่อนอนุมัติการตัดคลังสำหรับงานซ่อม</p>
        </div>
        <span class="chip-badge mono">รออนุมัติ <?= count($requests) ?> รายการ</span>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ใบงาน</th>
                        <th>อะไหล่</th>
                        <th>ช่างผู้ขอ</th>
                        <th class="text-right">ขอเบิก</th>
                        <th class="text-right">คงเหลือ</th>
                        <th class="text-right">มูลค่ารวม</th>
                        <th class="text-right">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" class="empty-state">ไม่มีคำขอเบิกอะไหล่ที่รอการพิจารณา</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r):
                            $enough = (int) $r['stock_quantity'] >= (int) $r['quantity'];
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('/tickets/' . $r['ticket_id'])) ?>" class="table-title-link"><span class="mono">#<?= (int) $r['ticket_id'] ?></span> <?= e($r['ticket_title']) ?></a>
                                <div class="table-sub"><?= e($r['ticket_location']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= e($r['part_name']) ?></div>
                                <div class="table-sub mono"><?= e($r['part_code']) ?></div>
                            </td>
                            <td><?= e($r['technician_name'] ?: '-') ?></td>
                            <td class="text-right tabular" style="font-weight: 700;"><?= (int) $r['quantity'] ?></td>
                            <td class="text-right">
                                <span class="chip-badge tabular" style="<?= $enough ? '' : 'color: var(--danger); border-color: var(--danger-border); background: var(--danger-soft);' ?>">
                                    <?= (int) $r['stock_quantity'] ?> ชิ้น
                                </span>
                            </td>
                            <td class="text-right tabular"><?= number_format((float) $r['total_price'], 2) ?></td>
                            <td class="text-right">
                                <div class="cell-actions">
                                    <form action="<?= e(url('/admin/parts-requests/' . $r['id'] . '/approve')) ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-primary btn-sm" <?= $enough ? '' : 'disabled' ?>>อนุมัติ</button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-danger-soft btn-sm"
                                            data-reject-part
                                            data-action-url="<?= e(url('/admin/parts-requests/' . $r['id'] . '/reject')) ?>">
                                        ปฏิเสธ
                                    </button>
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

<!-- Modal: Reject Part Request -->
<div id="reject-part-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">ปฏิเสธคำขอเบิกอะไหล่</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form id="reject-part-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="reject-part-reason" class="form-label">เหตุผล</label>
                    <textarea id="reject-part-reason" name="reason" rows="3" placeholder="ระบุเหตุผลในการไม่อนุมัติ..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-danger">ยืนยันปฏิเสธ</button>
                </div>
            </form>
        </div>
    </div>
</div>
