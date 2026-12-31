<?php
$roleEnum = \App\Enums\UserRole::tryFrom($profile['role'] ?? 'user');
?>
<div class="stack" style="max-width: 820px;">
    <div class="page-header">
        <div>
            <h1 class="page-title">โปรไฟล์และการตั้งค่าบัญชี</h1>
            <p class="page-subtitle">แก้ไขชื่อแสดงผลและเปลี่ยนรหัสผ่านสำหรับการเข้าสู่ระบบ</p>
        </div>
        <span class="<?= e($roleEnum ? $roleEnum->badgeClass() : 'role-pill') ?>">
            <?= e($roleEnum ? $roleEnum->label() : ($profile['role'] ?? 'user')) ?>
        </span>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">ข้อมูลทั่วไป</h2>
            </div>
            <div class="card-body">
                <form action="<?= e(url('/profile')) ?>" method="POST" class="form-stack">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="profile-name" class="form-label">ชื่อ-นามสกุล</label>
                        <input id="profile-name" type="text" name="name" required minlength="2" maxlength="150" value="<?= e($profile['name'] ?? '') ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">อีเมล</label>
                        <input type="email" value="<?= e($profile['email'] ?? '') ?>" disabled class="form-control" style="background: var(--bg-subtle); color: var(--ink-soft);">
                        <span class="form-hint">ไม่สามารถแก้ไขอีเมลได้ด้วยตนเอง ติดต่อผู้ดูแลระบบหากต้องการเปลี่ยนแปลง</span>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">บันทึกข้อมูล</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">เปลี่ยนรหัสผ่าน</h2>
            </div>
            <div class="card-body">
                <form action="<?= e(url('/profile/password')) ?>" method="POST" class="form-stack">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="cur-pw" class="form-label">รหัสผ่านปัจจุบัน</label>
                        <input id="cur-pw" type="password" name="current_password" required autocomplete="current-password" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="new-pw" class="form-label">รหัสผ่านใหม่</label>
                        <input id="new-pw" type="password" name="new_password" required minlength="8" autocomplete="new-password" placeholder="อย่างน้อย 8 ตัวอักษร" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="cfm-pw" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input id="cfm-pw" type="password" name="new_password_confirmation" required minlength="8" autocomplete="new-password" class="form-control">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-dark">เปลี่ยนรหัสผ่าน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
