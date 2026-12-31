<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$GLOBALS['__activePage'] = 'pets';
renderLayoutStart('pets', 'สมุดสัตว์เลี้ยงของฉัน');
?>

<div class="page-head">
    <div>
        <h1 class="page-title">สมุดสัตว์เลี้ยงของฉัน</h1>
        <p class="page-subtitle">ดูแผนโภชนาการรายตัว คำนวณใหม่ หรือโหลดกลับไปปรับแก้ในเครื่องคำนวณ</p>
    </div>
    <a href="index.php" class="btn btn-primary">+ เพิ่มแผนใหม่</a>
</div>

<div id="pets-guest-state" class="empty-state-card" hidden>
    <h2 class="empty-state-title">เข้าสู่ระบบเพื่อเก็บแผนสัตว์เลี้ยงหลายตัว</h2>
    <p class="empty-state-desc">บันทึกน้ำหนัก ประเภทอาหาร และตารางมื้อแยกตามน้องแต่ละตัว เพื่อกลับมาเปิดดูหรือปรับแก้ได้ทุกเมื่อ</p>
    <a href="auth.php" class="btn btn-primary">เข้าสู่ระบบ / สมัครสมาชิก</a>
</div>

<div id="pets-authed-area" hidden>
    <div class="filter-bar">
        <div class="filter-pills" role="group" aria-label="กรองตามชนิดสัตว์เลี้ยง">
            <button type="button" class="filter-pill is-active" data-filter-species="all">ทั้งหมด</button>
            <button type="button" class="filter-pill" data-filter-species="dog">สุนัข</button>
            <button type="button" class="filter-pill" data-filter-species="cat">แมว</button>
        </div>
        <span class="page-subtitle" id="pets-count-label">กำลังโหลด...</span>
    </div>

    <div id="pets-grid" class="pets-grid"></div>

    <div id="pets-empty-state" class="empty-state-card" hidden>
        <h2 class="empty-state-title">ยังไม่มีข้อมูลสัตว์เลี้ยงที่บันทึกไว้</h2>
        <p class="empty-state-desc">เริ่มต้นคำนวณแผนอาหารให้น้อง แล้วกด "บันทึกแผนนี้" เพื่อเก็บไว้ในสมุด</p>
        <a href="index.php" class="btn btn-primary">ไปคำนวณแผนแรก</a>
    </div>
</div>

<div class="modal-overlay" id="delete-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
    <div class="modal-card">
        <h3 id="delete-modal-title">ยืนยันการลบแผนสัตว์เลี้ยง</h3>
        <p id="delete-modal-message"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" data-modal-close="delete-confirm-modal">ยกเลิก</button>
            <button type="button" id="btn-confirm-delete" class="btn btn-danger">ยืนยันลบ</button>
        </div>
    </div>
</div>

<?php renderLayoutEnd(); ?>
