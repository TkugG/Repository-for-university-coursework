<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'เข้าสู่ระบบ - OpsDeck Helpdesk') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>?v=2.0">
</head>
<body>
<div class="auth-shell">
    <!-- Left Architectural Brand Panel -->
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

            <h1 class="auth-hero-title">ศูนย์ควบคุมงานแจ้งซ่อม<br>และติดตาม SLA แบบครบวงจร</h1>
            <p class="auth-hero-sub">
                บริหารคำขอซ่อม อนุมัติจ่ายงานช่าง เบิกอะไหล่จากคลัง และส่งมอบงานพร้อมหลักฐานในระบบเดียว
            </p>
        </div>

        <div class="sla-spec">
            <div class="sla-spec-head">ข้อกำหนดระดับบริการ (SLA Matrix)</div>
            <div class="sla-spec-row"><span>ด่วนที่สุด (Urgent)</span><span class="mono">4 ชั่วโมง</span></div>
            <div class="sla-spec-row"><span>สูง (High)</span><span class="mono">8 ชั่วโมง</span></div>
            <div class="sla-spec-row"><span>ปกติ (Normal)</span><span class="mono">24 ชั่วโมง</span></div>
            <div class="sla-spec-row"><span>ต่ำ (Low)</span><span class="mono">48 ชั่วโมง</span></div>
        </div>
    </section>

    <!-- Right Form Panel -->
    <main class="auth-panel-form">
        <div class="auth-card">
            <h2 class="auth-card-title">เข้าสู่ระบบ</h2>
            <p class="auth-card-sub">กรอกอีเมลและรหัสผ่านเพื่อเข้าใช้งานระบบแจ้งซ่อม</p>

            <?php if (!empty($flash)): ?>
                <div class="alert <?= ($flash['type'] ?? '') === 'error' ? 'alert--error' : (($flash['type'] ?? '') === 'info' ? 'alert--info' : 'alert--success') ?>" role="alert">
                    <span><?= e($flash['message'] ?? '') ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('/login')) ?>" method="POST" class="form-stack">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="login-email" class="form-label">อีเมล</label>
                    <input id="login-email" type="email" name="email" required autocomplete="email" placeholder="user@helpdesk.local" class="form-control">
                </div>

                <div class="form-group">
                    <label for="login-password" class="form-label">รหัสผ่าน</label>
                    <div class="password-wrap">
                        <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="กรอกรหัสผ่าน" class="form-control">
                        <button type="button" class="password-toggle" data-toggle-password="login-password">แสดง</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 8px;">เข้าสู่ระบบ</button>
            </form>

            <p class="auth-foot-link">
                ยังไม่มีบัญชีผู้ใช้? <a href="<?= e(url('/register')) ?>" style="font-weight: 600;">สมัครสมาชิกใหม่</a>
            </p>
        </div>
    </main>
</div>

<script src="<?= e(asset('/assets/js/app.js')) ?>?v=2.0"></script>
</body>
</html>
