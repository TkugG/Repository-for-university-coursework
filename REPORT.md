# 📋 Final Report — Pet Nutrition Studio Sandbox Audit, Hardening & E2E QA

> **โฟลเดอร์ทำงาน**: `C:\Dreaming\pet-nutrition_sandbox`  
> **การยืนยันโฟลเดอร์ต้นฉบับ**: `C:\Dreaming\pet-nutrition` **ไม่ถูกแก้ไขแม้แต่ไฟล์เดียว** (`13/13` SHA256 hashes ตรงกับ baseline 100%)  
> **ฐานข้อมูลทดสอบ**: `pet_nutrition_sandbox` (แยกออกจาก DB อื่นทั้งหมด และล้างข้อมูลทดสอบหมดแล้ว: `users=0`, `pets=0`)  
> **สภาพแวดล้อมที่ใช้รันจริง**: `C:\xampp\php\php.exe` (PHP `8.5.13` พร้อม `pdo_mysql`) + MariaDB (`127.0.0.1:3306`) + PHP Built-in Server (`http://127.0.0.1:8088` ผ่าน `router.php`)

---

## 1. สรุปภาพรวมสิ่งที่ดำเนินการ (Executive Summary)

1. **Stage 0 (Sandbox Setup & Git Baseline)**: สำรองโปรเจกต์ไป `C:\Dreaming\pet-nutrition_sandbox`, บันทึก SHA256 baseline ของไฟล์ต้นฉบับ 13 ไฟล์, และ `git init` เก็บ snapshot แรก (`e56329f`)
2. **Stage 1 (Architecture & Security Audit)**: อ่านตรวจทั้งโปรเจกต์แบบ read-only และบันทึกรายงานพร้อมแผนแก้ไขลง [STAGE1_AUDIT.md](file:///C:/Dreaming/pet-nutrition_sandbox/STAGE1_AUDIT.md) (`32d7c5f`)
3. **Stage 2 (Fix & Refactor แบบแยก Commit)**:
   - `7e210bf`: ลบไฟล์ซ้ำ/ไฟล์ตาย (`index.html`, `save-record.php`), สร้าง `.gitignore`, `.env.example`, `config/env.php`, `config/db.php` (singleton PDO), `config/security.php` (Security headers/CSP, Secure Session, CSRF, Rate Limit), `database/schema.sql` (clean schema + FK/index), `.htaccess`, `router.php`
   - `e9a5acd`: รวมสูตรคำนวณเข้า 4 OOP classes (`Pet`/`Dog`/`Cat`, `Food`, `FeedingCalculator`, `FeedingSchedule`) และเพิ่ม `NutritionValidator` เป็น Single Source of Truth
   - `89da328`: ปรับ `api.php` ให้ใช้ OOP + Validator + PDO, บังคับ HTTP Method (`405`), CSRF (`403`), Auth (`401`), Rate Limit (`429`), IDOR check (`403`/`404`), ไม่ leak error DB
   - `87547dc`: ปรับ `index.php`, `assets/js/app.js`, `assets/css/main.css` ลบ inline JS handlers (รองรับ strict `CSP: script-src 'self'`), ลบ `innerHTML` XSS sinks, ใช้ toast + delete modal, แก้ responsive มือถือ
   - `18209c4`: อัปเดต `README.md` และสร้างสคริปต์ทดสอบ `tests/verify_mvp.php`
4. **Stage 3 (Security Probe & Real Browser E2E Testing)**:
   - รัน `tests/verify_mvp.php` ผ่าน **50 / 50 รายการ (0 Failed)** (`c22ede3`)
   - ใช้ Browser Subagent ทดสอบหน้าเว็บจริงทุกปุ่มทุก Flow พบ **1 บั๊ก CSS จริง** (`.guest-tools`/`.user-tools` ตั้ง `display: flex` ทับ attribute `[hidden]` ทำให้ปุ่มทั้งสองกลุ่มแสดงซ้อนใน Header)
   - แก้ไขด้วย `[hidden] { display: none !important; }` (`9071133`) และส่ง Browser Subagent ตรวจสอบซ้ำ **ผ่านครบทั้ง 5 จุด** (Desktop + Mobile)
5. **Stage 4 (Final Report)**: สรุปผลทั้งหมดในไฟล์นี้

---

## 2. การตัดสินใจสถาปัตยกรรม & เปรียบเทียบทางเลือก (Work vs Not Work)

### 2.1 Vanilla PHP 8.x (Clean OOP + PDO) vs Slim vs Laravel
- **เลือกใช้**: **Vanilla PHP 8.x (Clean OOP + PDO)**
- **เหตุผลด้านความคุ้ม/ความเสี่ยง MVP**: โปรเจกต์มี 1 หน้า UI, 8 API actions, 2 ตาราง DB และ 4 OOP classes — การจัดโครงสร้าง OOP + `config/security.php` ทำได้เร็ว Deploy ง่ายบน XAMPP/Apache ไม่ต้องพึ่ง Composer runtime ใหญ่ และความเสี่ยง Regression ต่ำกว่าการย้ายไป Laravel ทั้งก้อน
- **จุดทบทวนย้ายไป Laravel ในอนาคต**: เมื่อมี RBAC หลายบทบาท, Email Verification / Password Reset, Billing/Subscription หรือ API เกิน ~20 endpoints

### 2.2 สิ่งที่ลองแล้ว Work vs ไม่ Work / ข้อจำกัดที่พบ
| เรื่องที่พบ / ลอง | ผลลัพธ์ | รายละเอียด |
| :--- | :---: | :--- |
| ใช้ `php` จาก PATH (WinGet PHP `8.4.25`) | ❌ ไม่ Work | ไม่มี extension `pdo_mysql` ทำให้ต่อ MySQL ไม่ได้ |
| สลับใช้ `C:\xampp\php\php.exe` (PHP `8.5.13`) | ✅ Work | มี `pdo_mysql`, `mbstring`, `json`, `session` ครบ |
| `http_get_last_response_headers` ใน `verify_mvp.php` | ❌ ผิด syntax รอบแรก | เขียนเป็นตัวแปร `$http_get_last_response_headers()` แก้เป็นฟังก์ชัน `http_get_last_response_headers()` (`c22ede3`) |
| Parity assertion `===` หลัง `json_decode` | ❌ False negative รอบแรก | `json_encode(550.0)` แปลงเป็น `int(550)` ทำให้ `int !== float` แก้โดยเทียบหลัง JSON round-trip (`50/50 PASS`) |
| Attribute `[hidden]` ร่วมกับ `.guest-tools { display: flex }` | ❌ บั๊กจริงที่ Browser E2E จับได้ | UA `[hidden]` ถูก CSS author ทับ แก้ด้วย `[hidden] { display: none !important; }` (`9071133`) แล้ว verify ซ้ำผ่าน 100% |
| Strict `CSP: script-src 'self'` + `createElement`/`textContent` | ✅ Work | 0 console error, 0 inline JS handlers, ป้องกัน XSS Payload `<img src=x onerror=...>` ได้จริง |
| ข้อจำกัด `webview_browser` (ปิด `page.evaluate`) | ⚠️ ข้อจำกัดเครื่องมือ | ไม่สามารถอ่านค่า `window.__xss` หรือ `document.documentElement.scrollWidth` ตรงๆ ผ่าน JS ได้ แต่ยืนยันได้ผ่าน `innerHTML` escaping, `img count = 0`, CSP, และ `boundingBox()` + horizontal scroll test (`0px` overflow) |

---

## 3. ตารางช่องโหว่ (ก่อนแก้ vs หลังแก้ + หลักฐานการทดสอบ)

| # | ระดับ | ช่องโหว่ | ก่อนแก้ (Baseline `e56329f`) | หลังแก้ | หลักฐานการทดสอบจริง |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 1 | 🔴 `CRITICAL` | Stored/DOM XSS | `openMyPetsModal` และ `renderTimeline` ต่อ string ลง `innerHTML +=` + inline `onclick` | เปลี่ยนเป็น `createElement` + `.textContent` ทั้งหมด, ใช้ JS closure, ลบ inline handlers และเปิด `CSP: script-src 'self'` | `verify_mvp.php`: บันทึก `<script>alert(1)</script>' OR 1=1 --` ได้ `201`; Browser E2E: บันทึก `น้อง<img src=x onerror=window.__xss=1>โบ้` แสดงเป็นข้อความ literal, `img` count = `0`, 0 console errors |
| 2 | 🔴 `CRITICAL` | Missing CSRF & `GET` Logout | ไม่มี CSRF token บน `login`, `register`, `logout`, `save_pet`, `delete_pet`; `logout` รับ `GET` | สร้าง `random_bytes(32)` + `hash_equals()` ตรวจ `X-CSRF-Token` ทุก POST เปลี่ยนสถานะ; บังคับ `405` เมื่อใช้ method ผิด | `verify_mvp.php`: POST ไม่มี CSRF -> `403` ทั้ง 5 action; GET `logout`/`save_pet`/`delete_pet`/`calculate` -> `405` |
| 3 | 🔴 `CRITICAL` | Error/Config Exposure & Dead Endpoint | `save-record.php` พัง (`classes/Nutrition.php` ไม่มีอยู่จริง), hardcode DB creds, leak `$e->getMessage()`, ไม่มี web blocking | ลบ `save-record.php` & `index.html`, ย้าย creds ไป `.env`, log error ฝั่ง server และส่ง HTTP 500 ข้อความทั่วไป, เพิ่ม `.htaccess` + `router.php` | `verify_mvp.php`: `/.env`, `/config/db.php`, `/classes/Pet.php`, `/database/schema.sql`, `/STAGE1_AUDIT.md`, `/router.php` -> `403` ทั้งหมด |
| 4 | 🟠 `HIGH` | IDOR Silent Success & Wrong Status Code | `save_pet` UPDATE / `delete_pet` คืน `200 {success:true}` แม้ข้าม user; unauth คืน `200` | ตรวจ `user_id` เจ้าของก่อนแก้/ลบ (`404`/`403`) + คง `AND user_id = ?`; unauth คืน `401` | `verify_mvp.php`: User B แก้/ลบ pet ของ User A -> `403` และข้อมูล User A ยังอยู่ครบ; `get_pets` ของ B -> `count=0`; unauth -> `401` |
| 5 | 🟠 `HIGH` | Session Fixation, Cookie Flags & Brute Force | ไม่ regenerate session ID, ไม่ตั้ง `HttpOnly`/`SameSite`, logout ไม่ล้าง cookie, ไม่มี validation/rate limit | `session_regenerate_id(true)` + rotate CSRF เมื่อ login/register, `HttpOnly` + `SameSite=Lax` + `use_strict_mode=1`, email/pw >=8 validation, rate limit 5 ครั้ง/300 วิ | `verify_mvp.php`: session ID เปลี่ยนหลัง register, cookie มี `HttpOnly; SameSite=Lax`, duplicate email -> `409`, bad register -> `400`, wrong login -> `401,401,401,401,401,429`, logout -> `logged_in:false` |
| 6 | 🟠 `HIGH` | Input Validation & DoS/`NAN` | `weight<=0` -> `NAN`, `meals=999999` -> DoS loop, undefined key warning, ไม่ตรวจ enum/เวลา | `NutritionValidator` + OOP constructor invariants บังคับช่วงค่าและ allowlist คืน `400` | `verify_mvp.php`: 12/12 invalid payloads (`-5`, `0`, `500`, `abc`, `kcal -85`, `5000`, `meals 0/999999`, `99:99`, `dragon`, `<script>`) -> `400` ทั้งหมด |
| 7 | 🟡 `MEDIUM` | PDO Emulated Prepares & Missing FK/Index | Default emulated prepares = true; `pets.user_id` ไม่มี FK/index; SQL dump มี PII | `ATTR_EMULATE_PREPARES => false`; เพิ่ม `idx_pets_user_id` + `fk_pets_user` (`ON DELETE CASCADE`); ล้าง PII ออกจาก schema | `SHOW CREATE TABLE pets` ยืนยันมี `idx_pets_user_id` และ `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` |
| 8 | 🟡 `MEDIUM` | Missing Security Headers | ไม่มี `CSP`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` | ส่งครบทุก response ผ่าน `sendSecurityHeaders()` | `verify_mvp.php`: `index.php` ส่ง `nosniff`, `DENY`, และ `CSP: script-src 'self'` |

---

## 4. ตารางผลการกดทดสอบทุกปุ่มและทุก Flow (Browser E2E + API Parity)

| รายการทดสอบ | สถานะ | หลักฐานที่สังเกตได้จริง |
| :--- | :---: | :--- |
| โหลดหน้าแรก (Desktop `1280x800`) | **Pass** | HTTP `200`, คำนวณค่าเริ่มต้นทันที: `บัดดี้ (10.0 kg)`, `175` กรัม/วัน, น้ำ `550` มล., RER `394`, Factor `1.60x`, DER `630`, `87.5 กรัม / มื้อ (2 มื้อ/วัน)` |
| สลับแท็บ `แมว` / `สุนัข` | **Pass** | กด `แมว` ซ่อน `#breed-size-container` (`visible: false, box: null` หลังแก้ `[hidden]`) และคำนวณใหม่ (`1.20x`, `472` kcal, `131` g); กด `สุนัข` กลับมาแสดงตามเดิม |
| ปุ่มน้ำหนัก `−` / `+` | **Pass** | กด `+` 2 ครั้ง และ `−` 1 ครั้ง น้ำหนัก `10.0 -> 10.5` (+0.5 net), RER `408`, DER `653`, `181` g |
| ช่วงวัย (`pup` / `adult` / `senior`) | **Pass** | `pup`: `2.00x`/`817`/`227`g, `senior`: `1.10x`/`449`/`125`g, `adult`: `1.60x`/`653`/`181`g |
| กิจกรรม (`low` / `normal` / `high`) | **Pass** | `low`: `1.36x`/`555`/`154`g, `high`: `2.00x`/`817`/`227`g, `normal`: `1.60x`/`653`/`181`g |
| ทำหมัน (`#is-neutered`) | **Pass** | ติ๊ก: `1.36x`/`555`/`154`g; เอาออก: `1.60x`/`653`/`181`g |
| ขนาดสายพันธุ์ (`small` / `medium` / `large`) | **Pass** | `small`: `1.76x`/`719`/`200`g, `large`: `1.44x`/`588`/`163`g, `medium`: `1.60x`/`653`/`181`g |
| Preset อาหารทั้ง 4 ปุ่ม (`360`, `385`, `85`, `95`) | **Pass** | เปลี่ยน `#food-cal`, radio `dry`/`wet`, `.active` chip และ `dailyGrams` ถูกต้อง (`181`, `170`, `769`, `688`) |
| จำนวนมื้อ `1–4` และเวลามื้อแรก | **Pass** | แสดงครบ 1, 2, 3, 4 แถว พร้อมชื่อมื้อ (`มื้อหลัก`, `มื้อเช้า/เย็น`, `มื้อเช้า/เที่ยง/เย็น`, `มื้อเช้า/เที่ยง/บ่าย/เย็น`); เปลี่ยน `06:30` (2 มื้อ) -> `06:30 น.` และ `18:30 น.` |
| เทียบผล JS/UI vs Backend PHP OOP (Benchmark) | **Pass** | สุนัข `โกลเด้น` `12.5`kg `adult` `high` ทำหมัน `large` `dry 360` `3` มื้อ `07:30` -> UI แสดง `RER 465`, `1.53x`, `DER 712`, `198g`, `688ml`, `65.9g/มื้อ` (`07:30/13:30/19:30 น.`) ตรงกับ PHP OOP JSON (`465.35`, `1.53`, `711.99`, `197.77`, `687.5`, `65.92`) และ `verify_mvp.php` parity `6/6 PASS` |
| Register (`qa_browser@example.com`) | **Pass** | HTTP `201`, แสดง `คุณ สมชาย ทดสอบ`, `📋 รายการของฉัน`, `ออกจากระบบ` (ซ่อนปุ่ม guest หลังแก้ `[hidden]`) |
| Login (รหัสผ่านผิด) | **Pass** | HTTP `401` (expected), toast `อีเมลหรือรหัสผ่านไม่ถูกต้อง`, ยังอยู่สถานะ Guest |
| Login (รหัสผ่านถูก) | **Pass** | HTTP `200`, เข้าสู่ระบบสำเร็จ, Header แสดงเฉพาะปุ่ม User |
| Save + XSS String ในชื่อน้อง | **Pass** | HTTP `201`, บันทึก `น้อง<img src=x onerror=window.__xss=1>โบ้` แล้วแสดงเป็นข้อความ literal, `img` count = `0`, ปุ่มเปลี่ยนเป็น `💾 อัปเดตข้อมูล` |
| Load/Edit + Update | **Pass** | โหลดกลับฟอร์มถูกต้อง แก้เป็น `น้องโบ้แก้ไข` `9.0`kg -> HTTP `200`, Modal อัปเดตเป็น `9.00 kg` |
| ปุ่ม `➖ ล้างฟอร์ม` | **Pass** | ช่องกรอกว่างทั้งหมด ผลคำนวณรีเซ็ตเป็น `0` / `-` / `0.00x` |
| Delete (ผ่าน Confirmation Modal) | **Pass** | กด `🗑️ ลบ` -> `🗑️ ยืนยันลบ` -> HTTP `200`, แสดง `ยังไม่มีข้อมูลสัตว์เลี้ยงที่บันทึกไว้` |
| Logout | **Pass** | POST `api.php?action=logout` -> HTTP `200`, กลับเป็น Guest header |
| Console Error & Unexpected Network Error | **Pass** | 0 console errors/warnings ตลอด 26+20 steps; มีเพียง 401 จาก negative login test ที่คาดไว้ |
| Responsive Desktop (`1280x800`) | **Pass** | Header สูง `72.8px`, แสดงเฉพาะปุ่มสถานะปัจจุบัน ไม่ล้น ไม่ทับกัน |
| Responsive Mobile (`375x812`) | **Pass** | Header compact (`116px` logged-out / `154.4px` logged-in), `body`/`main` กว้าง `360px` (375 - scrollbar 15px), horizontal scroll = `0px`, ไม่ซ้อน/ไม่คลิป |

---

## 5. สิ่งที่ยังเหลือค้างก่อนขึ้น Production จริง (Production Readiness Checklist)

1. **HTTPS / TLS & HSTS**: เปิดใช้งาน HTTPS และเพิ่ม header `Strict-Transport-Security` (เมื่อ HTTPS พร้อม cookie flag `Secure` จะเปิดอัตโนมัติใน `config/security.php`)
2. **MySQL Least-Privilege User**: เลิกใช้ `root` รหัสผ่านว่าง สร้าง DB user เฉพาะแอปที่มีสิทธิ์แค่ `SELECT, INSERT, UPDATE, DELETE` บน database เดียว
3. **Distributed Rate Limiting**: ย้ายการเก็บ rate limit จากไฟล์ `storage/rate_limits.json` ไปใช้ Redis หรือตารางฐานข้อมูลหากรันหลาย server/container
4. **Account Lifecycle**: เพิ่มระบบยืนยันอีเมล (Email Verification), ลืมรหัสผ่าน (Password Reset Token แบบ expire) และปุ่มลบบัญชี (PDPA/GDPR compliance)
5. **Logging, Monitoring & Backup**: ตั้ง structured error log rotation, uptime monitoring และ automated MySQL backup ตามรอบเวลา
6. **CI/Automated Regression Suite**: นำ `tests/verify_mvp.php` เข้า GitHub Actions / CI pipeline พร้อม test database อัตโนมัติ (หรือย้ายไป PHPUnit เมื่อโปรเจกต์โตขึ้น)
7. **Deployment Verification**: ตรวจว่า Apache/Nginx ของเซิร์ฟเวอร์จริงโหลด `.htaccess` หรือย้ายกฎ block sensitive paths เข้า server config ตรงๆ (เพราะ Nginx ไม่อ่าน `.htaccess`)
