# 🛡️ Stage 1 — Architecture & Security Audit Report (`Pet Nutrition Studio`)

> **ขอบเขตการตรวจ**: อ่านอย่างเดียว (Read-Only Audit) จากสำเนาต้นฉบับใน `C:\Dreaming\pet-nutrition_sandbox` (Commit Baseline: `e56329f`)  
> **สภาพแวดล้อมที่ตรวจพบ**:
> - WinGet PHP `8.4.25` (ใน `PATH`) **ไม่มี `pdo_mysql`**
> - XAMPP PHP `8.5.13` (`C:\xampp\php\php.exe`) **มี `pdo_mysql`, `mysqli`, `pdo_sqlite`, `mbstring`, `json`, `session`**
> - Apache (`Apache2.4`) และ MariaDB/MySQL (`mysql`) กำลังทำงานอยู่บน `127.0.0.1:3306`

---

## 📊 สรุปภาพรวม (Executive Summary)

- **คะแนนความปลอดภัย/ความสมบูรณ์ก่อนแก้**: **3.5 / 10 (ระดับเสี่ยงสูง — ยังไม่พร้อมเป็น MVP)**
- **สรุปใน 2 ประโยค**: ฟังก์ชันหลักคำนวณอาหารและจัดการข้อมูลสัตว์เลี้ยงมีโครงร่างชัดเจนแล้ว แต่โค้ดมีปัญหา **Split-Brain Architecture** (เอกสารอ้างว่าใช้ 4 OOP classes แต่ `api.php` เขียนสูตรคูณแยกต่างหากและต่อ DB ซ้ำ) พร้อมช่องโหว่สำคัญด้าน **DOM XSS**, **ขาด CSRF ทั้งระบบ**, **Error/Config Exposure**, **IDOR แบบเงียบ (Silent Success)**, **Session Fixation**, และ **ขาด Server-side Input Validation**

---

## 🏗️ 1. การตรวจสอบโครงสร้างไฟล์และสถาปัตยกรรม (Architecture Audit)

| ไฟล์ | สถานะ | ข้อค้นพบหลัก |
| :--- | :---: | :--- |
| `index.html` vs `index.php` | ❌ ซ้ำซ้อน/ขัดกัน | `index.html` เป็นไฟล์เก่าที่ยังค้างอยู่ (มีค่า default, มี `#res-meal-grams`, แต่ไม่มี `#breed-size-container`), ขณะที่ `index.php` มี `session_start()` แต่ค่าเริ่มต้นว่างทั้งหมด ทำให้เปิดหน้าแรกแสดง `0` และขาด `#res-meal-grams` นอกจากนี้ Apache `DirectoryIndex` มักเสิร์ฟ `index.html` ก่อน `index.php` |
| `save-record.php` | ❌ เสีย/อันตราย | เรียก `require_once 'classes/Nutrition.php'` ซึ่ง **ไม่มีอยู่จริง** (เกิด Fatal error + เปิดเผย path) และไม่มีการตรวจสอบ Authentication/CSRF เลย |
| `config/db.php` vs `api.php` | ❌ ต่อ DB ซ้ำ | ทั้งสองไฟล์ hardcode MySQL credentials (`localhost`, `root`, password ว่าง) แยกกัน `api.php` ไม่เคย `require` `config/db.php` และทั้งคู่ leak `$e->getMessage()` ออกสู่ Client |
| `classes/*.php` vs `api.php` vs `README.md` | ❌ Split-Brain | `README.md` ระบุว่า `api.php` ใช้ 4 คลาสหลัก (`Pet`/`Dog`/`Cat`, `Food`, `FeedingCalculator`, `FeedingSchedule`) แต่ในความเป็นจริง `api.php` **ไม่เคย import คลาสเหล่านี้เลย** และใช้ **สูตรคูณ (multiplicative)** ต่างจาก `classes/Pet.php` ที่ใช้ **สูตรบวก/ลบ (additive)** แถม `pup`/`senior` ใน `Pet.php` ไม่นำ `activity`/`neutered`/`breedSize` ไปคูณด้วย |
| `classes/FeedingCalculator.php` | ⚠️ ไม่ครบตามเอกสาร | ขาดการคำนวณปริมาณน้ำดื่ม (`weight * 55`) และขาด method รวมแผนการให้อาหารเป็นจุดเดียว |
| `classes/FeedingSchedule.php` | ⚠️ บั๊กป้ายชื่อมื้อ/สูตร | ขาด `calculatePortionPerMeal()` ตามที่ `README.md` ระบุ, ชื่อมื้อ `['มื้อเช้า', 'มื้อเที่ยง', 'มื้อเย็น', 'มื้อดึก']` ทำให้กรณี 2 มื้อแสดง `มื้อเที่ยง` ตอน 20:00 น. และใช้ `floor(12 / max(1, meals-1))` ทำให้เวลาคลาดเคลื่อน |
| `pet_nutrition_db.sql` | ⚠️ Schema ไม่สมบูรณ์ + PII | ขาด `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` และ index บน `user_id`; มี seed data อีเมลที่คล้ายข้อมูลจริง (`674230038@webmail.npru.ac.th`) ติดมาในไฟล์ SQL |
| `assets/js/app.js` | ⚠️ บั๊กแสดงผล & UX | ส่งค่าที่ผ่าน `escapeHtml()` เข้า `.textContent` ทำให้เกิด double-escaping; แสดง `factor.toFixed(1)` ทั้งที่ backend ปัด 2 ตำแหน่ง; `res-meal-sub` ขาดตัวเลขกรัม/มื้อ; ผูก event ซ้ำซ้อน (`oninput`/`onchange` บน `<form>` + manual call); ใช้ `alert()`/`confirm()` แบบ blocking |
| `assets/css/main.css` | ⚠️ Responsive ขาดจุดมือถือ | มีแค่ `@media (max-width: 850px)` แต่ไม่มี breakpoint มือถือ (`<=640px`) ทำให้ `.form-row-2`, `.segmented-pill-group` (4 มื้อ) และ `.header-container` มีความเสี่ยงล้นหน้าจอ 375px |

---

## ⚖️ 2. การตัดสินใจเรื่อง Framework (Vanilla PHP OOP + PDO vs Slim vs Laravel)

| เกณฑ์พิจารณา | Vanilla PHP 8.x (Clean OOP + PDO) | Slim Micro-framework | Laravel Full-stack |
| :--- | :---: | :---: | :---: |
| ระยะเวลาปรับเป็น MVP | **เร็วมาก** (แก้บนโครงสร้างเดิมได้ทันที) | ปานกลาง (ต้องลง Composer/DI/Middleware) | ช้า (ต้อง migrate routes, controllers, views, migrations) |
| ความซับซ้อนการ Deploy บน XAMPP | **ต่ำที่สุด** (วางใน htdocs หรือ `php -S` ได้เลย) | ปานกลาง (ต้องจัดการ rewrite + vendor) | สูง (ต้องใช้ public docroot, Composer, Artisan) |
| เครื่องมือ Security Built-in | ต้องเขียน helper เอง (`config/security.php`: CSRF, Session, Headers, Rate Limit) | ต้องต่อ middleware เพิ่ม | สูงมาก (มีครบในตัว) |
| ความเหมาะสมกับขนาดโปรเจกต์ปัจจุบัน | **เหมาะสมที่สุด** (1 หน้า UI, 8 API actions, 2 ตาราง DB, 4 OOP classes) | เกินความจำเป็นเล็กน้อยสำหรับตอนนี้ | Over-engineering สำหรับ MVP ปัจจุบัน |
| ความเสี่ยง Regression | ต่ำ | ปานกลาง | สูง |

### ✅ มติสถาปัตยกรรม (Decision)
**คง Vanilla PHP 8.x (Clean OOP + PDO)** และจัดโครงสร้างเลเยอร์ให้ชัดเจน (`config/`, `classes/`, `database/`, `tests/`) พร้อมย้ายสูตรคำนวณทั้งหมดเข้าสู่ OOP classes เป็น **Single Source of Truth**

**เงื่อนไขที่จะทบทวนย้ายไป Laravel ในอนาคต**:
- เมื่อมีผู้ใช้งานหลายบทบาท (RBAC / Admin / Vet Portal)
- เมื่อต้องการ Email Verification, Password Reset, OAuth2 หรือ Subscription Billing
- เมื่อ API ขยายเกิน ~20 endpoints หรือมีทีมหลายคนพัฒนาพร้อมกัน

---

## 📋 3. ตารางสรุปข้อค้นพบด้านความปลอดภัย (Security Findings Summary)

| ลำดับ | ระดับ | หัวข้อ | ไฟล์ / บรรทัด |
| :---: | :---: | :--- | :--- |
| 1 | 🔴 `CRITICAL` | Stored/DOM XSS ผ่าน `innerHTML +=` | `assets/js/app.js` (`openMyPetsModal`, `renderTimeline`) |
| 2 | 🔴 `CRITICAL` | ไม่มี CSRF Protection ทั้งระบบ & `logout` รับ `GET` | `api.php` (ทุก state-changing action) |
| 3 | 🔴 `CRITICAL` | Error/Config Exposure, Hardcoded DB Credentials & Dead Unauthenticated Endpoint | `save-record.php`, `config/db.php`, `api.php`, ไม่มี `.htaccess`/`router.php` |
| 4 | 🟠 `HIGH` | IDOR Silent Success & Status Code Auth ผิดพลาด | `api.php` (`save_pet` UPDATE, `delete_pet`, `get_pets`) |
| 5 | 🟠 `HIGH` | Session Fixation, Cookie Flags อ่อน, Logout ไม่หมดจด & Auth Validation/Rate Limit ขาดหาย | `api.php` (`login`, `register`, `logout`), `index.php` |
| 6 | 🟠 `HIGH` | ขาด Server-Side Input Validation (`NAN`, DoS loop, undefined key warning, enum bypass) | `api.php` (`calculate`, `save_pet`) |
| 7 | 🟡 `MEDIUM` | PDO Emulated Prepares & ขาด Foreign Key / Index | `api.php`, `config/db.php`, `pet_nutrition_db.sql` |
| 8 | 🟡 `MEDIUM` | ขาด HTTP Security Headers (`CSP`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`) | `index.php`, `api.php` |

---

## 🔍 4. รายละเอียดข้อค้นพบและการแก้ไข (Detailed Findings)

### 🔴 1. Stored/DOM XSS ผ่าน `innerHTML +=` (`assets/js/app.js`)
- **ความเสี่ยง (Risk & Impact)**: แม้ `openMyPetsModal()` จะใช้ `escapeHtml(pet.name)` แต่ฟิลด์อื่น (`pet.age_stage`, `pet.activity_level`, `pet.food_type`, `pet.calories_per_100g`, `pet.weight`, `pet.id`) และ `renderTimeline()` ถูกต่อสตริงลง `innerHTML` โดยตรง หากมีข้อมูลที่หลุด validation ใน DB หรือ API จะเกิด JavaScript Execution ในเบราว์เซอร์ผู้ใช้
- **สาเหตุ (Root Cause)**: สร้าง DOM ด้วย template literal + `innerHTML` และฝัง inline `onclick` ที่ต่อ JSON string ใน HTML attribute
- **แนวทางแก้ไข**: เปลี่ยนเป็น `document.createElement()` + `.textContent` ทั้งหมด และผูก click handler ผ่าน `addEventListener` ใน JS closure พร้อมเปิด `Content-Security-Policy: script-src 'self'` (ลบ inline event handler ออกจาก `index.php` ทั้งหมด)

### 🔴 2. ไม่มี CSRF Protection และ `logout` รับ `GET` (`api.php`)
- **ความเสี่ยง (Risk & Impact)**: เว็บอื่นสามารถบังคับเบราว์เซอร์เหยื่อส่ง `POST` มาสร้าง/แก้ไข/ลบข้อมูลสัตว์เลี้ยง หรือส่ง `<img src="http://localhost/.../api.php?action=logout">` เพื่อบังคับออกจากระบบได้
- **สาเหตุ (Root Cause)**: ไม่มีการสร้าง/ตรวจสอบ CSRF token และไม่จำกัด HTTP Method ต่อ action
- **แนวทางแก้ไข**: สร้าง `config/security.php` ออก token 256-bit (`random_bytes(32)`), ตรวจด้วย `hash_equals()` ผ่าน header `X-CSRF-Token` (หรือ `_csrf_token`) บนทุก `POST` ที่เปลี่ยนสถานะ (`login`, `register`, `logout`, `save_pet`, `delete_pet`) และบังคับ `405 Method Not Allowed` หากใช้ HTTP Method ผิด (ให้ `logout` เป็น `POST` เท่านั้น)

### 🔴 3. Error/Config Exposure & Dead Endpoint (`save-record.php`, `config/db.php`, `api.php`)
- **ความเสี่ยง (Risk & Impact)**: `config/db.php` และ `api.php` ส่งข้อความ `PDOException::getMessage()` กลับให้ Client (เปิดเผยชื่อ DB/user/host), hardcode credentials ในซอร์สโค้ด, ไม่มี `.htaccess`/router ป้องกันการเข้าถึง `config/`, `classes/`, `.sql`, `.env` ผ่าน HTTP และ `save-record.php` เป็นไฟล์ตายที่ทำให้เกิด Fatal error
- **แนวทางแก้ไข**: ลบ `save-record.php` และ `index.html`, ย้ายค่าเชื่อมต่อ DB ไป `.env` + `config/env.php`, ใช้ `getDatabaseConnection()` จุดเดียวใน `config/db.php`, log error จริงลง `error_log()` เท่านั้น, ส่ง HTTP 500 ข้อความทั่วไปให้ Client, เพิ่ม `.htaccess` และ `router.php` บล็อกไฟล์sensitive ทั้งหมด

### 🟠 4. IDOR Silent Success & Status Code Auth ผิดพลาด (`api.php`)
- **ความเสี่ยง (Risk & Impact)**: ผู้ใช้ B ส่ง `pet_id` ของผู้ใช้ A มาที่ `save_pet` (UPDATE) หรือ `delete_pet` แม้ query จะมี `AND user_id = ?` ป้องกันการแก้ DB ข้ามคนได้จริง แต่ API กลับตอบ HTTP 200 `{success: true}` เสมือนสำเร็จ และ Endpoint ที่ต้อง login กลับตอบ HTTP 200 แทน `401`
- **แนวทางแก้ไข**: ตรวจ `SELECT id, user_id FROM pets WHERE id = ?` ก่อน `UPDATE`/`DELETE` เพื่อตอบ `404` เมื่อไม่พบ และ `403 Forbidden` เมื่อไม่ใช่เจ้าของ (พร้อมยังรักษา `AND user_id = ?` ในคำสั่ง SQL เป็น defense-in-depth); Endpoint ที่ต้อง auth ตอบ `401 Unauthorized`

### 🟠 5. Session Fixation, Weak Cookie Flags & Auth Hardening (`api.php`, `index.php`)
- **ความเสี่ยง (Risk & Impact)**: ไม่มีการเรียก `session_regenerate_id(true)` หลัง login/register (เสี่ยง Session Fixation), ไม่ได้ตั้งค่า `HttpOnly`/`SameSite`/`use_strict_mode`, `logout` ไม่ลบ cookie/array `$_SESSION`, `register` ไม่ตรวจรูปแบบอีเมลหรือความยาวรหัสผ่าน, และ `login` ไม่มี Rate Limiting (เสี่ยง Brute Force)
- **แนวทางแก้ไข**: กำหนด cookie flags + `session.use_strict_mode=1`, regenerate session ID + CSRF token หลัง login/register, ล้าง session cookie หมดจดเมื่อ logout, ตรวจ email ด้วย `filter_var` และรหัสผ่าน 8–128 ตัวอักษร, และเพิ่ม file-based login rate limiting (5 ครั้งผิดใน 300 วินาที -> `429 Too Many Requests`)

### 🟠 6. ขาด Server-Side Input Validation (`api.php`)
- **ความเสี่ยง (Risk & Impact)**:
  - `weight <= 0` ทำให้ `pow($weight, 0.75)` คืน `NAN` และ `json_encode` พังคืน body ว่าง
  - `meals_count = 999999` ทำให้เกิด loop กิน CPU/Memory (DoS)
  - ไม่ตรวจ enum allowlist สำหรับ `species`, `age_stage`, `activity_level`, `breed_size`, `food_type` และรูปแบบเวลา `first_meal_time`
  - การเช็ก `$_POST['is_neutered']` โดยไม่ใช้ `??` ทำให้เกิด PHP Warning ปนกับ JSON เมื่อไม่ส่งคีย์นี้
- **แนวทางแก้ไข**: สร้าง `classes/NutritionValidator.php` เป็นตัวตรวจสอบกลางที่คืน HTTP `400 Bad Request` พร้อมข้อความภาษาไทยที่ชัดเจน และบังคับ invariants ใน constructors ของ OOP classes ทั้งหมด

### 🟡 7. PDO Emulated Prepares & Missing FK/Index
- **ความเสี่ยง (Risk & Impact)**: การไม่ปิด `PDO::ATTR_EMULATE_PREPARES` ทำให้ไม่ได้ใช้ native prepared statements และตาราง `pets` ขาด FK/index บน `user_id` ส่งผลต่อ integrity และประสิทธิภาพ
- **แนวทางแก้ไข**: ตั้ง `PDO::ATTR_EMULATE_PREPARES => false` และปรับ schema เพิ่ม `INDEX idx_pets_user_id (user_id)` กับ `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE` (ลบ PII seed data ออกจาก schema)

### 🟡 8. ขาด HTTP Security Headers
- **แนวทางแก้ไข**: ส่ง `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, และ `Content-Security-Policy` จาก `config/security.php` ทุก request

---

## 🛠️ 5. แผนการแก้ไขใน Stage 2 (Incremental Commits)

1. **Chunk 1 (`refactor(arch)`)**: ลบ `index.html` & `save-record.php`, เพิ่ม `.gitignore`, `.env.example`, `.env` (local), `config/env.php`, `config/db.php`, `config/security.php`, `database/schema.sql`, `pet_nutrition_db.sql` (clean), `.htaccess`, `router.php`
2. **Chunk 2 (`refactor(domain)`)**: Refactor `classes/Pet.php`, `classes/Food.php`, `classes/FeedingCalculator.php`, `classes/FeedingSchedule.php` และเพิ่ม `classes/NutritionValidator.php` เป็น Single Source of Truth
3. **Chunk 3 (`security(api)`)**: Refactor `api.php` ให้ใช้ OOP + Validator + PDO + CSRF + Rate Limiting + IDOR explicit checks + HTTP status codes ถูกต้อง
4. **Chunk 4 (`fix(ui)`)**: ปรับ `index.php`, `assets/js/app.js`, `assets/css/main.css` (ลบ inline handlers สำหรับ strict CSP, ลบ `innerHTML` XSS sinks, ใช้ toast & delete modal, แก้ responsive มือถือ, แก้บั๊กแสดงผลตัวเลข)
5. **Chunk 5 (`docs(test)`)**: อัปเดต `README.md` ให้ตรงความจริง และเพิ่ม `tests/verify_mvp.php` สำหรับทดสอบ Stage 3
