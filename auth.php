<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$GLOBALS['__activePage'] = 'auth';
renderLayoutStart('auth', 'บัญชีผู้ใช้');

$loggedIn = isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
$userName = $loggedIn ? (string)($_SESSION['user_name'] ?? 'ผู้ใช้งาน') : '';
$safeUserName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
?>

<div class="page-head">
    <div>
        <h1 class="page-title">บัญชีผู้ใช้</h1>
        <p class="page-subtitle">จัดการบัญชีเพื่อบันทึกและเรียกดูแผนโภชนาการของสัตว์เลี้ยงทุกตัว</p>
    </div>
</div>

<?php if ($loggedIn): ?>
    <section class="empty-state-card" id="auth-signed-in-card">
        <h2 class="empty-state-title">เข้าสู่ระบบในชื่อ <?= $safeUserName ?></h2>
        <p class="empty-state-desc">คุณสามารถบันทึกแผนอาหาร ดูรายการสัตว์เลี้ยงทั้งหมด หรือคำนวณแผนใหม่ได้ทันที</p>
        <div class="modal-actions">
            <a href="pets.php" class="btn btn-primary">เปิดสมุดสัตว์เลี้ยง</a>
            <button type="button" class="btn btn-danger-outline" id="btn-auth-logout">ออกจากระบบ</button>
        </div>
    </section>
<?php else: ?>
    <div class="auth-grid">
        <section class="auth-intro">
            <div>
                <h2>วางแผนอาหารสัตว์เลี้ยงอย่างเป็นระบบ</h2>
                <p>แยกโปรไฟล์สุนัขและแมวหลายตัว พร้อมเก็บสูตรอาหารและเวลามื้อให้กลับมาเปิดดูได้ตลอด</p>
            </div>
            <ul class="auth-benefits">
                <li>&bull; บันทึกไม่จำกัดจำนวนตัว แก้ไขและลบได้ทันที</li>
                <li>&bull; คำนวณ RER / DER จาก backend เดียวกันทุกหน้า</li>
                <li>&bull; ป้องกัน CSRF และตรวจสอบสิทธิ์เจ้าของข้อมูลทุกคำขอ</li>
            </ul>
        </section>

        <section class="auth-panel">
            <div class="auth-tabs" role="tablist" aria-label="สลับเข้าสู่ระบบหรือสมัครสมาชิก">
                <button type="button" class="auth-tab is-active" role="tab" aria-selected="true" data-auth-tab="login">เข้าสู่ระบบ</button>
                <button type="button" class="auth-tab" role="tab" aria-selected="false" data-auth-tab="register">สมัครสมาชิก</button>
            </div>

            <form id="login-form" data-auth-panel="login">
                <div class="field">
                    <label class="field-label" for="login-email">อีเมล</label>
                    <input type="email" id="login-email" class="input" maxlength="100" placeholder="name@example.com" required autocomplete="email">
                </div>
                <div class="field">
                    <label class="field-label" for="login-password">รหัสผ่าน</label>
                    <input type="password" id="login-password" class="input" maxlength="128" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <div id="login-error" class="inline-alert" role="alert" hidden></div>
                <button type="submit" class="btn btn-primary btn-full">เข้าสู่ระบบ</button>
            </form>

            <form id="register-form" data-auth-panel="register" hidden>
                <div class="field">
                    <label class="field-label" for="reg-name">ชื่อ-นามสกุล</label>
                    <input type="text" id="reg-name" class="input" maxlength="100" placeholder="ระบุชื่อของคุณ" required autocomplete="name">
                </div>
                <div class="field">
                    <label class="field-label" for="reg-email">อีเมล</label>
                    <input type="email" id="reg-email" class="input" maxlength="100" placeholder="name@example.com" required autocomplete="email">
                </div>
                <div class="field">
                    <label class="field-label" for="reg-password">รหัสผ่าน (อย่างน้อย 8 ตัวอักษร)</label>
                    <input type="password" id="reg-password" class="input" minlength="8" maxlength="128" placeholder="อย่างน้อย 8 ตัวอักษร" required autocomplete="new-password">
                </div>
                <div id="register-error" class="inline-alert" role="alert" hidden></div>
                <button type="submit" class="btn btn-primary btn-full">สร้างบัญชีใหม่</button>
            </form>
        </section>
    </div>
<?php endif; ?>

<?php renderLayoutEnd(); ?>
