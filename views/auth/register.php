<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'สมัครสมาชิก - OpsDeck Helpdesk') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>?v=2.0">
</head>
<body>
<div class="auth-shell">
    <section class="auth-panel-brand" aria-hidden="true">
        <div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <div class="brand-mark">
                    <?= svg_icon('wrench', 'icon') ?>
                </div>
                <div>
                    <div class="brand-title" style="font-size: 18px;">OpsDeck</div>
                    <div class="brand-sub">IT &amp; Facility Helpdesk</div>
                </div>
            </div>

            <h1 class="auth-hero-title">เปิดบัญชีผู้แจ้งซ่อม<br>และติดตามสถานะได้ทันที</h1>
            <p class="auth-hero-sub">
                สร้างใบแจ้งซ่อม แนบภาพหน้างาน สื่อสารกับช่างเทคนิค และประเมินความพึงพอใจเมื่อปิดงาน
            </p>
        </div>

        <div class="sla-spec">
            <div class="sla-spec-head">ขั้นตอนการทำงานหลัก (Lifecycle)</div>
            <div class="sla-spec-row"><span>1. เปิดคำขอ &amp; รออนุมัติ</span><span class="mono">Pending</span></div>
            <div class="sla-spec-row"><span>2. จ่ายงานช่าง &amp; เริ่มเดินทาง</span><span class="mono">Assigned</span></div>
            <div class="sla-spec-row"><span>3. ดำเนินการซ่อม / เบิกอะไหล่</span><span class="mono">In Progress</span></div>
            <div class="sla-spec-row"><span>4. ตรวจรับงาน &amp; ให้คะแนน</span><span class="mono">Closed</span></div>
        </div>
    </section>

    <main class="auth-panel-form">
        <div class="auth-card">
            <h2 class="auth-card-title">สมัครสมาชิก</h2>
            <p class="auth-card-sub">รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร</p>

            <?php if (!empty($flash)): ?>
                <div class="alert <?= ($flash['type'] ?? '') === 'error' ? 'alert--error' : 'alert--success' ?>" role="alert">
                    <span><?= e($flash['message'] ?? '') ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('/register')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="reg-name" class="form-label">ชื่อ-นามสกุล</label>
                    <input id="reg-name" type="text" name="name" required minlength="2" maxlength="150" placeholder="สมศรี มีสุข" class="form-control">
                </div>

                <div class="form-group">
                    <label for="reg-email" class="form-label">อีเมล</label>
                    <input id="reg-email" type="email" name="email" required autocomplete="email" placeholder="somsri@company.com" class="form-control">
                </div>

                <div class="form-group">
                    <label for="reg-password" class="form-label">รหัสผ่าน</label>
                    <div class="password-wrap">
                        <input id="reg-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="อย่างน้อย 8 ตัวอักษร" class="form-control">
                        <button type="button" class="password-toggle" data-toggle-password="reg-password">แสดง</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-password-confirm" class="form-label">ยืนยันรหัสผ่าน</label>
                    <input id="reg-password-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="กรอกรหัสผ่านอีกครั้ง" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">สร้างบัญชีผู้ใช้</button>
            </form>

            <p class="auth-foot-link">
                มีบัญชีอยู่แล้ว? <a href="<?= e(url('/login')) ?>" style="font-weight: 600;">เข้าสู่ระบบ</a>
            </p>
        </div>
    </main>
</div>

<script src="<?= e(asset('/assets/js/app.js')) ?>?v=2.0"></script>
</body>
</html>
