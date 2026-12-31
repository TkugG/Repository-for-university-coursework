<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">คลังอะไหล่และอุปกรณ์</h1>
            <p class="page-subtitle">จัดการรหัสอะไหล่ จำนวนคงเหลือ และราคาต่อหน่วย</p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="add-part-modal">
            <?= svg_icon('plus', 'icon icon-sm') ?>
            <span>เพิ่มอะไหล่ใหม่</span>
        </button>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัสอะไหล่</th>
                        <th>ชื่ออะไหล่</th>
                        <th class="text-right">คงเหลือ</th>
                        <th class="text-right">ราคาต่อหน่วย (บาท)</th>
                        <th class="text-right">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($parts)): ?>
                        <tr><td colspan="5" class="empty-state">ยังไม่มีรายการอะไหล่ในคลัง</td></tr>
                    <?php else: ?>
                        <?php foreach ($parts as $p):
                            $isLow = (int) $p['stock_quantity'] <= 5;
                        ?>
                        <tr>
                            <td class="mono" style="font-weight: 600;"><?= e($p['part_code']) ?></td>
                            <td style="font-weight: 500;"><?= e($p['name']) ?></td>
                            <td class="text-right">
                                <span class="chip-badge tabular" style="<?= $isLow ? 'background: var(--danger-soft); color: var(--danger); border-color: var(--danger-border);' : '' ?>">
                                    <?= (int) $p['stock_quantity'] ?> ชิ้น<?= $isLow ? ' (ใกล้หมด)' : '' ?>
                                </span>
                            </td>
                            <td class="text-right tabular" style="font-weight: 600;"><?= number_format((float) $p['unit_price'], 2) ?></td>
                            <td class="text-right">
                                <div class="cell-actions">
                                    <button type="button"
                                            class="btn btn-secondary btn-sm"
                                            data-edit-part
                                            data-action-url="<?= e(url('/admin/inventory/' . $p['id'])) ?>"
                                            data-code="<?= e($p['part_code']) ?>"
                                            data-name="<?= e($p['name']) ?>"
                                            data-stock="<?= (int) $p['stock_quantity'] ?>"
                                            data-price="<?= e((string) $p['unit_price']) ?>">
                                        แก้ไข
                                    </button>
                                    <form action="<?= e(url('/admin/inventory/' . $p['id'] . '/delete')) ?>" method="POST" data-confirm="ยืนยันลบรายการอะไหล่นี้หรือไม่?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger-soft btn-sm">ลบ</button>
                                    </form>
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

<!-- Modal: Add Part -->
<div id="add-part-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">เพิ่มอะไหล่ใหม่</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/admin/inventory')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">รหัสอะไหล่ <span class="required-mark">*</span></label>
                    <input type="text" name="part_code" required minlength="2" maxlength="50" placeholder="เช่น RAM-DDR5-16G" class="form-control mono">
                </div>
                <div class="form-group">
                    <label class="form-label">ชื่ออะไหล่ <span class="required-mark">*</span></label>
                    <input type="text" name="name" required minlength="2" maxlength="150" placeholder="ชื่ออุปกรณ์หรืออะไหล่" class="form-control">
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">จำนวนคงเหลือ</label>
                        <input type="number" name="stock_quantity" min="0" value="0" required class="form-control tabular">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ราคาต่อหน่วย (บาท)</label>
                        <input type="number" name="unit_price" min="0" step="0.01" value="0" required class="form-control tabular">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Part -->
<div id="edit-part-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">แก้ไขข้อมูลอะไหล่</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form id="edit-part-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">รหัสอะไหล่ <span class="required-mark">*</span></label>
                    <input id="edit-part-code" type="text" name="part_code" required minlength="2" maxlength="50" class="form-control mono">
                </div>
                <div class="form-group">
                    <label class="form-label">ชื่ออะไหล่ <span class="required-mark">*</span></label>
                    <input id="edit-part-name" type="text" name="name" required minlength="2" maxlength="150" class="form-control">
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">จำนวนคงเหลือ</label>
                        <input id="edit-part-stock" type="number" name="stock_quantity" min="0" required class="form-control tabular">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ราคาต่อหน่วย (บาท)</label>
                        <input id="edit-part-price" type="number" name="unit_price" min="0" step="0.01" required class="form-control tabular">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
