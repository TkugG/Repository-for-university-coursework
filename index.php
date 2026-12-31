<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
$GLOBALS['__activePage'] = 'calculator';
renderLayoutStart('calculator', 'คำนวณโภชนาการ');
?>

<div class="page-head">
    <div>
        <h1 class="page-title">คำนวณแผนโภชนาการ</h1>
        <p class="page-subtitle">ปรับข้อมูลด้านล่าง แล้วดูปริมาณอาหารและตารางมื้ออัปเดตสดทันที</p>
    </div>
</div>

<!-- Top Live Feeding Prescription Hero -->
<section class="prescription-hero" aria-label="สรุปแผนการให้อาหาร">
    <div class="hero-summary-col">
        <div class="hero-top-row">
            <span class="pet-badge" id="badge-pet-info">บัดดี้ (10.0 kg)</span>
            <span class="kpi-label">อ้างอิง AAFCO / NRC</span>
        </div>

        <div class="hero-kpis">
            <div class="kpi-primary">
                <div>
                    <div class="kpi-label">ปริมาณอาหารต่อวัน</div>
                    <div>
                        <span class="kpi-figure" id="res-daily-grams">0</span>
                        <span class="kpi-unit">กรัม</span>
                    </div>
                </div>
                <div class="kpi-sub" id="res-meal-sub">0.0 กรัม / มื้อ</div>
            </div>

            <div class="kpi-tile">
                <div class="kpi-label">น้ำดื่มขั้นต่ำ (<span id="res-water-name">บัดดี้</span>)</div>
                <div class="kpi-tile-value"><span id="res-water-val">0</span> มล.</div>
            </div>

            <div class="kpi-tile">
                <div class="kpi-label">พลังงานสุทธิ (DER)</div>
                <div class="kpi-tile-value"><span id="res-der">0</span> kcal</div>
            </div>
        </div>

        <div class="energy-strip" aria-label="สูตรพลังงาน">
            <span>RER <strong id="res-rer">0</strong></span>
            <span class="energy-math-sep">&times;</span>
            <span>Factor <strong id="res-factor">0.00x</strong></span>
            <span class="energy-math-sep">=</span>
            <span>DER <strong id="res-der-inline">0</strong> kcal</span>
        </div>
    </div>

    <div class="hero-timeline-panel">
        <div class="timeline-heading">
            <span>ไทม์ไลน์มื้ออาหารประจำวัน (24 ชม.)</span>
            <span class="kpi-label" id="res-meal-count-label">2 มื้อ</span>
        </div>
        <div id="timeline-svg-wrap" class="timeline-svg-wrap" aria-label="กราฟเวลามื้ออาหาร"></div>
        <div id="timeline-list" class="timeline-rows"></div>
    </div>

    <div id="calc-error" class="inline-alert" role="alert" hidden></div>

    <div class="hero-actions">
        <button type="button" id="btn-save-pet" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <polyline points="17 21 17 13 7 13 7 21"/>
                <polyline points="7 3 7 8 15 8"/>
            </svg>
            <span class="btn-label">บันทึกแผนนี้</span>
        </button>
        <button type="button" id="btn-reset-form" class="btn btn-secondary">ล้างค่า</button>
    </div>
</section>

<!-- Mobile Stepper Tabs (< 960px only) -->
<nav class="step-switcher" aria-label="ขั้นตอนกรอกข้อมูล">
    <button type="button" class="step-tab is-active" data-step-target="1">1. ข้อมูลน้อง</button>
    <button type="button" class="step-tab" data-step-target="2">2. อาหาร</button>
    <button type="button" class="step-tab" data-step-target="3">3. มื้ออาหาร</button>
</nav>

<!-- 3-Column Control Deck (Desktop) / 1-Step Panel (Mobile) -->
<form id="petForm" class="control-deck" novalidate>
    <!-- Panel 1: Pet Profile -->
    <section class="deck-panel is-active" data-step-panel="1" aria-labelledby="panel-title-1">
        <div class="panel-head">
            <span class="panel-index">1</span>
            <h2 class="panel-title" id="panel-title-1">โปรไฟล์สัตว์เลี้ยง</h2>
        </div>

        <div class="species-switch">
            <button type="button" class="species-btn active" id="tab-dog" data-species="dog" aria-pressed="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 5.172C10 3.782 8.423 2.679 6.5 3c-2.823.47-4.113 6.006-4 7 .08.703 1.725 1.722 3.656 1 1.261-.472 1.96-1.45 2.344-2.5"/>
                    <path d="M14.267 5.172c0-1.39 1.577-2.493 3.5-2.172 2.823.47 4.113 6.006 4 7-.08.703-1.725 1.722-3.656 1-1.261-.472-1.855-1.45-2.239-2.5"/>
                    <path d="M8 14v.5M16 14v.5"/>
                    <path d="M11.25 16.25h1.5L12 17l-.75-.75Z"/>
                    <path d="M4.42 11.247A13.152 13.152 0 0 0 4 14.556C4 18.728 7.582 21 12 21s8-2.272 8-6.444c0-1.061-.162-2.2-.493-3.309m-9.243-6.082A8.801 8.801 0 0 1 12 5c.78 0 1.5.108 2.161.306"/>
                </svg>
                <span>สุนัข</span>
            </button>
            <button type="button" class="species-btn" id="tab-cat" data-species="cat" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5c.67 0 1.35.09 2 .26 1.78-2 5.03-2.84 6.42-2.26 1.4.58-.42 7-.42 7 .57 1.07 1 2.24 1 3.44C21 17.9 16.97 21 12 21s-9-3.1-9-7.56c0-1.25.5-2.4 1-3.44 0 0-1.89-6.42-.5-7 1.39-.58 4.72.23 6.5 2.23A9.04 9.04 0 0 1 12 5Z"/>
                    <path d="M8 14v.5M16 14v.5"/>
                    <path d="M11.25 16.25h1.5L12 17l-.75-.75Z"/>
                </svg>
                <span>แมว</span>
            </button>
        </div>

        <div class="field-grid-2">
            <div class="field">
                <label class="field-label" for="pet-name">ชื่อน้อง</label>
                <input type="text" id="pet-name" class="input" value="บัดดี้" maxlength="100" placeholder="เช่น บัดดี้">
            </div>
            <div class="field">
                <label class="field-label" for="pet-weight">น้ำหนัก (กก.)</label>
                <div class="stepper">
                    <button type="button" class="stepper-btn" id="btn-weight-dec" data-weight-step="-0.5" aria-label="ลดน้ำหนัก">−</button>
                    <input type="number" step="0.1" id="pet-weight" class="stepper-input" value="10.0" min="0.1" max="200">
                    <button type="button" class="stepper-btn" id="btn-weight-inc" data-weight-step="0.5" aria-label="เพิ่มน้ำหนัก">+</button>
                </div>
            </div>
        </div>

        <div class="field">
            <span class="field-label">ช่วงวัย</span>
            <div class="seg-group">
                <label class="seg-item"><input type="radio" name="age-stage" value="pup"><span class="seg-label">ลูกสัตว์</span></label>
                <label class="seg-item"><input type="radio" name="age-stage" value="adult" checked><span class="seg-label">โตเต็มวัย</span></label>
                <label class="seg-item"><input type="radio" name="age-stage" value="senior"><span class="seg-label">สูงวัย</span></label>
            </div>
        </div>

        <div class="field">
            <span class="field-label">ระดับกิจกรรม</span>
            <div class="seg-group">
                <label class="seg-item"><input type="radio" name="activity-level" value="low"><span class="seg-label">น้อย</span></label>
                <label class="seg-item"><input type="radio" name="activity-level" value="normal" checked><span class="seg-label">ปกติ</span></label>
                <label class="seg-item"><input type="radio" name="activity-level" value="high"><span class="seg-label">คึกคักมาก</span></label>
            </div>
        </div>

        <div class="field">
            <label class="toggle-card" for="is-neutered">
                <input type="checkbox" id="is-neutered" value="1">
                <span>ทำหมันแล้ว (ลดตัวคูณ &times;0.85)</span>
            </label>
        </div>

        <div class="field" id="breed-size-container">
            <label class="field-label" for="breed-size">ขนาดสายพันธุ์ (สุนัข)</label>
            <select id="breed-size" class="input">
                <option value="small">พันธุ์เล็ก (&lt; 10 kg)</option>
                <option value="medium" selected>พันธุ์กลาง (10-25 kg)</option>
                <option value="large">พันธุ์ใหญ่ (&gt; 25 kg)</option>
            </select>
        </div>

        <div class="step-nav-row">
            <span></span>
            <button type="button" class="btn btn-primary" data-step-target="2">ถัดไป: อาหาร &rarr;</button>
        </div>
    </section>

    <!-- Panel 2: Food & Calories -->
    <section class="deck-panel" data-step-panel="2" aria-labelledby="panel-title-2">
        <div class="panel-head">
            <span class="panel-index">2</span>
            <h2 class="panel-title" id="panel-title-2">อาหารและพลังงาน</h2>
        </div>

        <div class="field">
            <span class="field-label">ประเภทอาหาร</span>
            <div class="seg-group">
                <label class="seg-item"><input type="radio" name="food-type" value="dry" checked><span class="seg-label">อาหารเม็ด (Dry)</span></label>
                <label class="seg-item"><input type="radio" name="food-type" value="wet"><span class="seg-label">อาหารเปียก (Wet)</span></label>
            </div>
        </div>

        <div class="field">
            <label class="field-label" for="food-cal">พลังงานต่อ 100 กรัม (kcal / 100g)</label>
            <input type="number" id="food-cal" class="input" value="360" min="10" max="1000" step="1" placeholder="10 - 1000">
        </div>

        <div class="field">
            <span class="field-label">เลือกค่ามาตรฐานตามท้องตลาด</span>
            <div class="preset-grid">
                <button type="button" class="preset-chip active" data-preset-kcal="360" data-preset-type="dry">เม็ดมาตรฐาน (360)</button>
                <button type="button" class="preset-chip" data-preset-kcal="385" data-preset-type="dry">เม็ดลูกสัตว์ (385)</button>
                <button type="button" class="preset-chip" data-preset-kcal="85" data-preset-type="wet">เปียกเพาช์ (85)</button>
                <button type="button" class="preset-chip" data-preset-kcal="95" data-preset-type="wet">เปียกกระป๋อง (95)</button>
            </div>
        </div>

        <div class="clinical-note">
            ตรวจสอบค่า kcal/100g บนฉลากถุงอาหารจริงเพื่อความแม่นยำสูงสุด ถ้าฉลากแสดงเป็น kcal/kg ให้หาร 10
        </div>

        <div class="step-nav-row">
            <button type="button" class="btn btn-secondary" data-step-target="1">&larr; ย้อนกลับ</button>
            <button type="button" class="btn btn-primary" data-step-target="3">ถัดไป: มื้ออาหาร &rarr;</button>
        </div>
    </section>

    <!-- Panel 3: Feeding Schedule -->
    <section class="deck-panel" data-step-panel="3" aria-labelledby="panel-title-3">
        <div class="panel-head">
            <span class="panel-index">3</span>
            <h2 class="panel-title" id="panel-title-3">จัดตารางมื้ออาหาร</h2>
        </div>

        <div class="field">
            <span class="field-label">จำนวนมื้อต่อวัน</span>
            <div class="seg-group">
                <label class="seg-item"><input type="radio" name="meals-count" value="1"><span class="seg-label">1 มื้อ</span></label>
                <label class="seg-item"><input type="radio" name="meals-count" value="2" checked><span class="seg-label">2 มื้อ</span></label>
                <label class="seg-item"><input type="radio" name="meals-count" value="3"><span class="seg-label">3 มื้อ</span></label>
                <label class="seg-item"><input type="radio" name="meals-count" value="4"><span class="seg-label">4 มื้อ</span></label>
            </div>
        </div>

        <div class="field">
            <label class="field-label" for="start-time">เวลามื้อแรก</label>
            <input type="time" id="start-time" class="input" value="08:00">
        </div>

        <div class="clinical-note">
            ระบบกระจายมื้ออาหารอัตโนมัติในช่วง 12 ชั่วโมงนับจากมื้อแรก ควรประเมินรูปร่างสัตว์เลี้ยงทุก 2–4 สัปดาห์
            &middot; <a href="guide.php">ดูสูตรและตัวคูณทั้งหมด</a>
        </div>

        <div class="step-nav-row">
            <button type="button" class="btn btn-secondary" data-step-target="2">&larr; ย้อนกลับ</button>
            <button type="button" class="btn btn-primary" id="btn-step-done">ดูสรุปด้านบน &uarr;</button>
        </div>
    </section>
</form>

<?php renderLayoutEnd(); ?>
