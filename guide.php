<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$GLOBALS['__activePage'] = 'guide';
renderLayoutStart('guide', 'คู่มือ AAFCO / NRC');
?>

<div class="page-head">
    <div>
        <h1 class="page-title">คู่มือการคำนวณ AAFCO / NRC</h1>
        <p class="page-subtitle">สูตรและตัวคูณทั้งหมดที่ระบบใช้จริงในคลาส PHP Backend</p>
    </div>
    <a href="index.php" class="btn btn-primary">กลับไปคำนวณแผนอาหาร</a>
</div>

<div class="guide-grid">
    <section class="guide-card span-2">
        <h2>1. สูตรพื้นฐาน RER และ DER</h2>
        <p>ระบบคำนวณพลังงานขณะพักผ่อน (Resting Energy Requirement) ก่อนคูณด้วยปัจจัยเฉพาะตัวของสัตว์เลี้ยงแต่ละตัว</p>
        <div class="formula-box">RER = 70 &times; (น้ำหนัก กก.)^0.75 &nbsp;&nbsp;|&nbsp;&nbsp; DER = RER &times; Factor &nbsp;&nbsp;|&nbsp;&nbsp; น้ำดื่ม &approx; 55 มล. &times; น้ำหนัก กก.</div>
        <p>ปริมาณอาหารต่อวัน (กรัม) คำนวณจาก <strong>DER &divide; (kcal/100g &divide; 100)</strong> และแบ่งเท่ากันตามจำนวนมื้อ 1–4 มื้อในช่วง 12 ชั่วโมง</p>
    </section>

    <section class="guide-card">
        <h2>2. ตัวคูณสุนัข (Dog)</h2>
        <p>นำตัวคูณทั้ง 4 หมวดมาคูณกันแล้วปัดทศนิยม 2 ตำแหน่ง</p>
        <div class="table-scroll">
            <table class="ref-table">
                <thead>
                    <tr><th>ปัจจัย</th><th>ตัวเลือก</th><th>ตัวคูณ</th></tr>
                </thead>
                <tbody>
                    <tr><td>ช่วงวัย (Base)</td><td>ลูกสัตว์ / โตเต็มวัย / สูงวัย</td><td>2.0 / 1.6 / 1.1</td></tr>
                    <tr><td>กิจกรรม</td><td>น้อย / ปกติ / คึกคักมาก</td><td>0.85 / 1.0 / 1.25</td></tr>
                    <tr><td>ทำหมัน</td><td>ทำหมันแล้ว / ยังไม่ทำหมัน</td><td>0.85 / 1.0</td></tr>
                    <tr><td>ขนาดพันธุ์</td><td>เล็ก / กลาง / ใหญ่</td><td>1.1 / 1.0 / 0.9</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="guide-card">
        <h2>3. ตัวคูณแมว (Cat)</h2>
        <p>นำตัวคูณทั้ง 3 หมวดมาคูณกันแล้วปัดทศนิยม 2 ตำแหน่ง</p>
        <div class="table-scroll">
            <table class="ref-table">
                <thead>
                    <tr><th>ปัจจัย</th><th>ตัวเลือก</th><th>ตัวคูณ</th></tr>
                </thead>
                <tbody>
                    <tr><td>ช่วงวัย (Base)</td><td>ลูกสัตว์ / โตเต็มวัย / สูงวัย</td><td>2.5 / 1.2 / 1.0</td></tr>
                    <tr><td>กิจกรรม</td><td>น้อย / ปกติ / คึกคักมาก</td><td>0.85 / 1.0 / 1.20</td></tr>
                    <tr><td>ทำหมัน</td><td>ทำหมันแล้ว / ยังไม่ทำหมัน</td><td>0.85 / 1.0</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="guide-card span-2">
        <h2>4. ค่าพลังงานอาหารอ้างอิงตามท้องตลาด</h2>
        <p>ใช้เป็นค่าเริ่มต้นเท่านั้น แนะนำให้อ่านค่าจริงจากฉลากถุงอาหาร (ME kcal/100g)</p>
        <div class="table-scroll">
            <table class="ref-table">
                <thead>
                    <tr><th>ประเภทอาหาร</th><th>ตัวอย่าง</th><th>พลังงานมาตรฐาน</th></tr>
                </thead>
                <tbody>
                    <tr><td>อาหารเม็ด (Dry)</td><td>สูตรมาตรฐานสุนัข/แมวโต</td><td>360 kcal / 100g</td></tr>
                    <tr><td>อาหารเม็ด (Dry)</td><td>สูตรลูกสัตว์ (Puppy / Kitten)</td><td>385 kcal / 100g</td></tr>
                    <tr><td>อาหารเปียก (Wet)</td><td>ซองเพาช์มาตรฐาน</td><td>85 kcal / 100g</td></tr>
                    <tr><td>อาหารเปียก (Wet)</td><td>แบบกระป๋องเนื้อแน่น</td><td>95 kcal / 100g</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php renderLayoutEnd(); ?>
