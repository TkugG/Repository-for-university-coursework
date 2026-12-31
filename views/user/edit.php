<div class="stack" style="max-width: 760px;">
    <div class="page-header">
        <div class="page-header-left">
            <a href="<?= e(url('/tickets/' . $ticket['id'])) ?>" class="btn btn-secondary btn-icon" title="กลับใบงาน" aria-label="กลับใบงาน">
                <?= svg_icon('arrow-left', 'icon icon-sm') ?>
            </a>
            <div>
                <h1 class="page-title">แก้ไขใบงาน <span class="mono">#<?= (int) $ticket['id'] ?></span></h1>
                <p class="page-subtitle">แก้ไขรายละเอียดได้เฉพาะขณะที่ใบงานยังอยู่ในสถานะ "รออนุมัติ"</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="<?= e(url('/tickets/' . $ticket['id'] . '/edit')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="edit-category" class="form-label">หมวดหมู่งานซ่อม <span class="required-mark">*</span></label>
                        <select id="edit-category" name="category_id" required class="form-control">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) $ticket['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit-priority" class="form-label">ระดับความเร่งด่วน <span class="required-mark">*</span></label>
                        <select id="edit-priority" name="priority" required class="form-control">
                            <option value="low" <?= $ticket['priority'] === 'low' ? 'selected' : '' ?>>ต่ำ — SLA 48 ชม.</option>
                            <option value="normal" <?= $ticket['priority'] === 'normal' ? 'selected' : '' ?>>ปกติ — SLA 24 ชม.</option>
                            <option value="high" <?= $ticket['priority'] === 'high' ? 'selected' : '' ?>>สูง — SLA 8 ชม.</option>
                            <option value="urgent" <?= $ticket['priority'] === 'urgent' ? 'selected' : '' ?>>ด่วนที่สุด — SLA 4 ชม.</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit-location" class="form-label">สถานที่ / อาคาร / ชั้น / ห้อง <span class="required-mark">*</span></label>
                    <input id="edit-location" type="text" name="location" required minlength="2" maxlength="255" value="<?= e($ticket['location']) ?>" class="form-control">
                </div>

                <div class="form-group">
                    <label for="edit-title" class="form-label">หัวข้อปัญหา <span class="required-mark">*</span></label>
                    <input id="edit-title" type="text" name="title" required minlength="3" maxlength="255" value="<?= e($ticket['title']) ?>" class="form-control">
                </div>

                <div class="form-group">
                    <label for="edit-description" class="form-label">รายละเอียดและอาการ <span class="required-mark">*</span></label>
                    <textarea id="edit-description" name="description" rows="4" required minlength="5" maxlength="5000" class="form-control"><?= e($ticket['description']) ?></textarea>
                </div>

                <div class="form-actions">
                    <a href="<?= e(url('/tickets/' . $ticket['id'])) ?>" class="btn btn-secondary">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
</div>
