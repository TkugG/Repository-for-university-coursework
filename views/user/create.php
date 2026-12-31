<div class="stack" style="max-width: 760px;">
    <div class="page-header">
        <div class="page-header-left">
            <a href="<?= e(url('/dashboard')) ?>" class="btn btn-secondary btn-icon" title="กลับหน้ารายการ" aria-label="กลับหน้ารายการ">
                <?= svg_icon('arrow-left', 'icon icon-sm') ?>
            </a>
            <div>
                <h1 class="page-title">เปิดใบแจ้งซ่อมใหม่</h1>
                <p class="page-subtitle">ระบุหมวดหมู่ สถานที่ และอาการที่พบเพื่อให้ช่างเข้าดำเนินการได้ตรงจุด</p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="<?= e(url('/tickets')) ?>" method="POST" enctype="multipart/form-data" class="form-stack">
                <?= csrf_field() ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="ticket-category" class="form-label">หมวดหมู่งานซ่อม <span class="required-mark">*</span></label>
                        <select id="ticket-category" name="category_id" required class="form-control">
                            <option value="">-- เลือกหมวดหมู่ปัญหา --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ticket-priority" class="form-label">ระดับความเร่งด่วน <span class="required-mark">*</span></label>
                        <select id="ticket-priority" name="priority" required class="form-control">
                            <option value="low">ต่ำ — SLA 48 ชม.</option>
                            <option value="normal" selected>ปกติ — SLA 24 ชม.</option>
                            <option value="high">สูง — SLA 8 ชม.</option>
                            <option value="urgent">ด่วนที่สุด — SLA 4 ชม.</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ticket-location" class="form-label">สถานที่ / อาคาร / ชั้น / ห้อง <span class="required-mark">*</span></label>
                    <input id="ticket-location" type="text" name="location" required minlength="2" maxlength="255" placeholder="เช่น อาคาร A ชั้น 3 ห้องประชุม 302" class="form-control">
                </div>

                <div class="form-group">
                    <label for="ticket-title" class="form-label">หัวข้อปัญหา <span class="required-mark">*</span></label>
                    <input id="ticket-title" type="text" name="title" required minlength="3" maxlength="255" placeholder="เช่น แอร์มีน้ำหยด, เครื่องคอมพิวเตอร์เปิดไม่ติด" class="form-control">
                </div>

                <div class="form-group">
                    <label for="ticket-description" class="form-label">รายละเอียดและอาการ <span class="required-mark">*</span></label>
                    <textarea id="ticket-description" name="description" rows="4" required minlength="5" maxlength="5000" placeholder="อธิบายอาการ เวลาที่เริ่มพบปัญหา และผลกระทบต่อการทำงาน..." class="form-control"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">แนบรูปถ่ายหน้างานหรือไฟล์ PDF (ไม่บังคับ)</label>
                    <div id="dropzone" class="dropzone">
                        <input type="file" name="attachment" id="file-input" class="hidden" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf">
                        <div style="color: var(--accent-hover); margin-bottom: 8px;">
                            <?= svg_icon('camera', 'icon-lg') ?>
                        </div>
                        <div style="font-weight: 600; color: var(--ink);">คลิกเพื่อเลือกไฟล์ หรือลากไฟล์มาวางที่นี่</div>
                        <div class="form-hint" style="margin-top: 4px;">รองรับ JPG, PNG, GIF, WEBP และ PDF ขนาดไม่เกิน 5 MB</div>
                        <div id="file-preview" class="dropzone-preview hidden"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="<?= e(url('/dashboard')) ?>" class="btn btn-secondary">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary">ส่งใบแจ้งซ่อม</button>
                </div>
            </form>
        </div>
    </div>
</div>
