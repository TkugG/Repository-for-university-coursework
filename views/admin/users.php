<div class="stack">
    <div class="page-header">
        <div>
            <h1 class="page-title">จัดการผู้ใช้งาน</h1>
            <p class="page-subtitle">เพิ่ม แก้ไขบทบาท และดูแลบัญชีผู้ใช้ภายในระบบ</p>
        </div>
        <button type="button" class="btn btn-primary" data-modal-open="add-user-modal">
            <?= svg_icon('plus', 'icon icon-sm') ?>
            <span>เพิ่มผู้ใช้งาน</span>
        </button>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัส</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>อีเมล</th>
                        <th>บทบาท</th>
                        <th>วันที่สร้าง</th>
                        <th class="text-right">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $roleEnum = \App\Enums\UserRole::tryFrom($u['role']);
                    ?>
                    <tr>
                        <td class="mono" style="font-weight: 600;">#<?= (int) $u['id'] ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span class="user-avatar user-avatar--light" style="width: 30px; height: 30px; font-size: 12px;">
                                    <?= e(mb_substr($u['name'], 0, 1, 'UTF-8')) ?>
                                </span>
                                <span style="font-weight: 600;"><?= e($u['name']) ?></span>
                            </div>
                        </td>
                        <td class="mono"><?= e($u['email']) ?></td>
                        <td>
                            <span class="<?= e($roleEnum ? $roleEnum->badgeClass() : 'role-pill') ?>">
                                <?= e($roleEnum ? $roleEnum->label() : $u['role']) ?>
                            </span>
                        </td>
                        <td class="tabular"><?= e(date('d/m/Y H:i', strtotime($u['created_at']))) ?></td>
                        <td class="text-right">
                            <div class="cell-actions">
                                <button type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-edit-user
                                        data-action-url="<?= e(url('/admin/users/' . $u['id'])) ?>"
                                        data-name="<?= e($u['name']) ?>"
                                        data-email="<?= e($u['email']) ?>"
                                        data-role="<?= e($u['role']) ?>">
                                    แก้ไข
                                </button>
                                <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                                    <form action="<?= e(url('/admin/users/' . $u['id'] . '/delete')) ?>" method="POST" data-confirm="ยืนยันลบผู้ใช้งานนี้หรือไม่?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger-soft btn-sm">ลบ</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add User -->
<div id="add-user-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">เพิ่มผู้ใช้งานใหม่</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="<?= e(url('/admin/users')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">ชื่อ-นามสกุล <span class="required-mark">*</span></label>
                    <input type="text" name="name" required minlength="2" maxlength="150" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">อีเมล <span class="required-mark">*</span></label>
                    <input type="email" name="email" required class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">บทบาท <span class="required-mark">*</span></label>
                    <select name="role" class="form-control">
                        <option value="user">ผู้แจ้งซ่อม</option>
                        <option value="technician">ช่างเทคนิค</option>
                        <option value="admin">ผู้ดูแลระบบ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">รหัสผ่าน <span class="required-mark">*</span></label>
                    <input type="password" name="password" required minlength="8" placeholder="อย่างน้อย 8 ตัวอักษร" class="form-control">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">เพิ่มผู้ใช้งาน</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit User -->
<div id="edit-user-modal" class="modal-backdrop hidden">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">แก้ไขข้อมูลผู้ใช้งาน</h3>
            <button type="button" class="modal-close" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form id="edit-user-form" action="" method="POST" class="form-stack">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">ชื่อ-นามสกุล <span class="required-mark">*</span></label>
                    <input id="edit-user-name" type="text" name="name" required minlength="2" maxlength="150" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">อีเมล <span class="required-mark">*</span></label>
                    <input id="edit-user-email" type="email" name="email" required class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">บทบาท <span class="required-mark">*</span></label>
                    <select id="edit-user-role" name="role" class="form-control">
                        <option value="user">ผู้แจ้งซ่อม</option>
                        <option value="technician">ช่างเทคนิค</option>
                        <option value="admin">ผู้ดูแลระบบ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">รหัสผ่านใหม่ (เว้นว่างหากไม่เปลี่ยน)</label>
                    <input id="edit-user-password" type="password" name="password" minlength="8" placeholder="อย่างน้อย 8 ตัวอักษร" class="form-control">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
