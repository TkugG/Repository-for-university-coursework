<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">จัดการหมวดหมู่ปัญหา</h1>
            <p class="page-subtitle">กำหนดหมวดหมู่เพื่อใช้จำแนกใบงานและแสดงผลสถิติ</p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="add-cat-modal">
            <?= svg_icon('plus', 'icon icon-sm') ?>
            <span>เพิ่มหมวดหมู่</span>
        </button>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัส</th>
                        <th>ชื่อหมวดหมู่</th>
                        <th>คำอธิบาย</th>
                        <th class="text-right">จำนวนใบงาน</th>
                        <th class="text-right">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                    <tr>
                        <td class="mono" style="font-weight: 600;">#<?= (int) $c['id'] ?></td>
                        <td style="font-weight: 600;"><?= e($c['name']) ?></td>
                        <td><?= e($c['description'] ?? '-') ?></td>
                        <td class="text-right"><span class="chip-badge tabular"><?= (int) ($c['ticket_count'] ?? 0) ?></span></td>
                        <td class="text-right">
                            <div class="cell-actions">
                                <button type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-edit-category
                                        data-action-url="<?= e(url('/admin/categories/' . $c['id'])) ?>"
                                        data-name="<?= e($c['name']) ?>"
                                        data-description="<?= e($c['description'] ?? '') ?>">
                                    แก้ไข
                                </button>
                                <form action="<?= e(url('/admin/categories/' . $c['id'] . '/delete')) ?>" method="POST" data-confirm="ยืนยันลบหมวดหมู่นี้หรือไม่?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger-soft btn-sm">ลบ</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Category -->
<div id="add-cat-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">เพิ่มหมวดหมู่ปัญหา</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/admin/categories')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">ชื่อหมวดหมู่ <span class="required-mark">*</span></label>
                    <input type="text" name="name" required minlength="2" maxlength="150" placeholder="เช่น Hardware, Software, Network" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" rows="3" placeholder="รายละเอียดประเภทของปัญหา..." class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Category -->
<div id="edit-cat-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">แก้ไขหมวดหมู่ปัญหา</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form id="edit-cat-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">ชื่อหมวดหมู่ <span class="required-mark">*</span></label>
                    <input id="edit-cat-name" type="text" name="name" required minlength="2" maxlength="150" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea id="edit-cat-desc" name="description" rows="3" class="form-control"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
