# Stage 1 — Architecture & Security Audit

> **โปรเจกต์:** Smart IT & Facility Helpdesk (`Helpdesk--main`)
> **Sandbox Path:** `C:\Dreaming\Helpdesk--main`
> **วันที่ตรวจสอบ:** 2026-12-31
> **หมายเหตุเรื่องขอบเขต (Scope Adaptation):** ข้อความต้นทางบางส่วนของคำสั่งอ้างถึง `pet-nutrition_sandbox` และฟีเจอร์เครื่องคำนวณโภชนาการสัตว์ ซึ่งเป็นข้อความเทมเพลตที่ติดมาจากงานก่อนหน้า แต่ URL Repository และโฟลเดอร์เป้าหมายที่ระบุคือ `Helpdesk--main` ดังนั้นการ Audit, Refactor, Security Probe และ E2E Testing ทั้งหมดจึงยึดขอบเขตที่ **`C:\Dreaming\Helpdesk--main` เท่านั้น** และไม่แตะต้องไฟล์ภายนอกโฟลเดอร์นี้

---

## 1. สภาพแวดล้อมที่ตรวจสอบพบ (Runtime Environment)

| รายการ | ค่าที่พบ | หมายเหตุ |
|---|---|---|
| WinGet PHP (`php`) | PHP 8.4.25 | **ไม่มี `pdo_mysql`** (มีเฉพาะ `pdo_sqlite`) — ใช้รัน MariaDB ไม่ได้ |
| XAMPP PHP (`C:\xampp\php\php.exe`) | PHP 8.5.13 | มีครบ: `pdo_mysql`, `pdo_sqlite`, `mysqli`, `fileinfo`, `mbstring` — **ใช้ตัวนี้เป็นหลัก** |
| Database Server | MariaDB 10.11.19 (`127.0.0.1:3306`) | กำลังรันอยู่แล้ว — แยกฐานข้อมูลทดลองชื่อ `helpdesk_sandbox` เพื่อไม่กระทบ DB อื่น |
| Web Server (Local) | `C:\xampp\php\php.exe -S 127.0.0.1:8088 -t public` | ทดสอบเฉพาะ localhost เท่านั้น |

---

## 2. การตรวจโครงสร้างไฟล์ & Documentation Drift

### โครงสร้างหลัก
- **Entry Point:** `index.php` (root) `require_once public/index.php` เพื่อรองรับการวางบน XAMPP Apache ขณะที่ `public/index.php` ทำหน้าที่เป็น Front Controller + Router
- **Layering:** แบ่งชั้น PSR-4 (`App\`) ชัดเจน: `src/Core/`, `src/Controllers/`, `src/Services/`, `src/Repositories/`, `src/Enums/`, `src/Observers/`
- **Views:** `views/` แยกตามบทบาท (`auth/`, `user/`, `technician/`, `admin/`, `layouts/`, `emails/`)

### ปัญหาเชิงโครงสร้างและเอกสารไม่ตรงโค้ดจริง
1. **README Drift:** `README.md` อธิบายระบบเก่าที่มี **6 ตาราง / 5 สถานะ (`open..closed`) / priority (`low..critical`)** พร้อมฟีเจอร์ Quick Login และ Mail Logs UI แต่โค้ดจริงมี **9 ตาราง** (`users`, `categories`, `spare_parts`, `tickets`, `ticket_repair_logs`, `ticket_parts_used`, `status_logs`, `comments`, `ratings`), **9 สถานะ** (`pending_approval`, `approved`, `assigned`, `en_route`, `in_progress`, `waiting_parts`, `resolved`, `closed`, `cancelled`), priority (`low`, `normal`, `high`, `urgent`), เส้นทาง `/quick-login` ที่เป็น dead route และยังไม่มีหน้า Mail Logs จริง
2. **Schema Duplication (ผิดหลัก Single Source of Truth):** `schema.sql` เก็บ DDL สำหรับ MySQL/MariaDB ขณะที่ `src/Core/Database.php::initSqliteSchema()` ฮาร์ดโค้ด SQL + Seed Data สำหรับ SQLite ซ้ำอีก ~200 บรรทัด ส่วน `setup_db.php` ก็ตั้งค่า PDO แยกต่างหาก
3. **Dual-Driver SQL Bug:** `TicketRepository::getAverageResolutionTimeHours()` ใช้ `TIMESTAMPDIFF(MINUTE, ...)` ซึ่งเป็นฟังก์ชันเฉพาะ MySQL/MariaDB ทำให้ **พังทันทีเมื่อสลับไปใช้ SQLite fallback**
4. **Hardcoded Database Name:** `schema.sql` ฝัง `CREATE DATABASE it_helpdesk; USE it_helpdesk;` ทำให้ import เข้าฐานข้อมูลอื่น (เช่น `helpdesk_sandbox`) พังหรือไปเขียนทับ DB ผิดตัว

---

## 3. Architecture Decision Record (ADR): Vanilla OOP PHP vs Framework

| เกณฑ์พิจารณา | คง Vanilla OOP PHP + PDO (จัดระเบียบเพิ่ม) | ย้ายไป Laravel / Slim |
|---|---|---|
| ความคุ้มค่ากับ MVP | **สูงมาก** — มี MVC, Router, Middleware, Service, Repo, Enum, Observer อยู่แล้ว | ต่ำ — ต้องเขียนใหม่เกือบ 40+ ไฟล์ |
| ความเสี่ยง Regression | **ต่ำ** — แก้ตรงจุดตามช่องโหว่และจัด Single Source of Truth ได้ทันที | สูง — เสี่ยงทำ flow 9 สถานะ, การเบิกอะไหล่, และ UI เพี้ยน |
| การพกพา / รันบน XAMPP | **ดีเยี่ยม** — ไม่ต้องลง Composer dependency ใหญ่, รัน `php -S` ได้ทันที | ต้องใช้ vendor ขนาดใหญ่และตั้งค่าเพิ่มเติม |
| ความปลอดภัย (Security) | เพียงพอระดับ MVP หากแก้ Auth/CSRF/IDOR/XSS/Upload/Headers ให้ครบ | มี default ที่ดี แต่ไม่ได้แก้ Logic/IDOR แทนเราอัตโนมัติ |

**การตัดสินใจ:** **คง Vanilla OOP PHP 8.2+ (Custom MVC + Repository + Service + PDO)** แล้ว refactor เฉพาะจุดที่ซ้ำซ้อน (`SchemaManager` เดียวกัน) และอุดช่องโหว่ความปลอดภัยให้ครบถ้วน เพื่อส่งมอบ MVP ที่เสถียร รันได้จริงทั้ง MariaDB และ SQLite

---

## 4. ผลการตรวจสอบความปลอดภัย (Security Audit — 14 Findings)

| ID | ระดับ | ช่องโหว่ / ปัญหา | ไฟล์และบรรทัดที่พบ | ผลกระทบ | แผนแก้ไข (Stage 2) |
|---|---|---|---|---|---|
| **V1** | **CRITICAL** | Unauthenticated IDOR ใน `GET /api/tickets/{id}` | `src/Controllers/ApiController.php:43-52` | ใครก็ได้ที่ไม่ล็อกอินสามารถดึงข้อมูลใบงาน ชื่อ และอีเมลผู้แจ้งได้ | ใส่ `AuthMiddleware` ให้ `/api/*` และตรวจ `canViewTicket()` (403 หากไม่มีสิทธิ์) |
| **V2** | **CRITICAL** | Cross-User IDOR ใน `POST /tickets/{id}/comments` | `src/Controllers/TicketController.php:197-227` | User คนอื่นส่งคอมเมนต์และอัปโหลดไฟล์แนบใส่ใบงานผู้อื่นได้ | ตรวจสิทธิ์ด้วย `canCommentOnTicket()` ก่อนบันทึกหรือรับไฟล์ |
| **V3** | **CRITICAL** | Technician IDOR & State-Machine Bypass | `src/Controllers/TechnicianController.php:60-85, 148-252`, `src/Services/TicketStatusService.php:207-247` | ช่างเข้าดู/เบิกอะไหล่/ปิดงาน/คอมเมนต์งานช่างคนอื่นได้ และ `resolveTicketWithLog()` ข้าม `validateStateTransition()` และ `checkPermission()` | สร้าง `findAuthorizedJob()` ใน Controller และบังคับตรวจ State + Permission ใน `resolveTicketWithLog()` |
| **V4** | **HIGH** | Unassigned Ticket Takeover โดยช่าง | `src/Services/TicketStatusService.php:358` | เงื่อนไข `if ($ticket['technician_id'] && ...)` เปิดช่องให้ช่างเปลี่ยนสถานะใบงานที่ยังไม่ได้มอบหมาย (`NULL`) | บังคับ `(int)($ticket['technician_id'] ?? 0) === $actorId` |
| **V5** | **HIGH** | ขาด CSRF บน API Mutation และ Logout แบบ GET | `public/index.php:99, 259-263` | `PATCH /api/tickets/{id}/status` ไม่มี `AuthMiddleware`/`CsrfMiddleware`, และ `GET /logout` โดน CSRF logout ได้ | ใส่ `AuthMiddleware` + `CsrfMiddleware` ให้ API mutation และเปลี่ยน `/logout` เป็น `POST` พร้อม CSRF |
| **V6** | **HIGH** | Stored XSS ผ่าน Inline `onclick` & Attribute | `views/admin/users.php:40,51`, `categories.php:46`, `inventory.php:64`, `tickets.php:371,379` | ค่าจาก DB ถูกแทรกใน string JS ของ `onclick="..."` เสี่ยงหลุดบริบท JS/HTML | ลบ inline `onclick` ทั้งหมด เปลี่ยนไปใช้ `data-*` attributes + Event Delegation ใน `app.js` และ escape ทุกค่าด้วย `e()` |
| **V7** | **HIGH** | Reflected XSS ในหน้า 404 | `src/Core/Router.php:86` | แสดง `$requestUri` ดิบลง HTML โดยไม่ escape | Escape ด้วย `e($requestUri)` และแยกเป็นหน้า `views/errors/404.php` |
| **V8** | **HIGH** | เปิดเสิร์ฟ `/uploads/` แบบไม่ Auth + ตรวจไฟล์แค่นามสกุล | `src/Services/FileUploadService.php`, `public/index.php:71-80` | บุคคลภายนอกโหลดไฟล์แนบได้, อนุญาต `.txt`/`.zip`, ไม่ตรวจ MIME จริงด้วย `finfo` | บังคับ `Auth::check()`, ตรวจชื่อไฟล์+`realpath()`, ส่ง `nosniff`, ตรวจ MIME ด้วย `finfo`, อนุญาตเฉพาะรูปภาพ+PDF |
| **V9** | **HIGH** | Open Redirect ผ่าน `HTTP_REFERER` / `intended_url` | `src/Core/Middleware/CsrfMiddleware.php:22`, `Response.php:16-22`, `AuthController.php:111-116` | Redirect ไปโดเมนภายนอกได้หาก header/session ถูกป้อน URL ภายนอก | สร้าง `Response::isSafeRedirectPath()` อนุญาตเฉพาะ relative local path หรือ same-origin |
| **V10** | **HIGH** | Input Validation อ่อน | `AuthController::register`, `AdminController`, `TechnicianController::closeJob`, `TicketController::store` | รับอีเมลมั่ว, รหัสผ่าน 1 ตัว, สต็อก/ราคา/ชั่วโมงติดลบ, role/priority มั่ว, category ไม่มีอยู่จริง | เพิ่ม validation เข้มงวดทุก endpoint ที่รับ input |
| **V11** | **HIGH** | SQL Portability Bug & Dynamic Column Update | `TicketRepository.php:216,343`, `Database.php:45` | `TIMESTAMPDIFF` พังบน SQLite, `update()` ไม่มี allowlist คอลัมน์, ชื่อ DB ใน `CREATE DATABASE` ไม่ผ่าน validation | แยกคำนวณ MTTR ตาม driver, เพิ่ม allowlist คอลัมน์, validate ชื่อ DB ด้วย regex |
| **V12** | **MEDIUM** | Session Fixation, Cookie Flags & ขาด Rate Limit | `src/Core/Auth.php:11-39` | ไม่ regenerate session ID หลัง login, ไม่ตั้ง `HttpOnly`/`SameSite`, brute-force login ได้ | ตั้ง `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, regenerate ID + CSRF token, เพิ่ม rate limiter 5 ครั้ง/5 นาที |
| **V13** | **MEDIUM** | TOCTOU Stock Race & State Guard Gap | `TicketStatusService.php:252-304` | การตัดสต็อกตรวจใน PHP ก่อนแล้วค่อยลดทีหลัง และ `assignTechnician()` ยอมจ่ายงานที่ปิดแล้วได้ | เพิ่ม `decreaseStockAtomic()` และตรวจสถานะที่อนุญาตก่อนมอบหมายช่าง |
| **V14** | **MEDIUM** | Error/Config Exposure & Hygiene | `Response.php`, `EmailNotificationService.php`, `public/index.php` | แสดง raw exception ใน UI, `extract()` ไม่มี `EXTR_SKIP`, `email.log` พังถ้าโฟลเดอร์ไม่มี, ปิด TLS verify, ไม่มี security headers, `substr()` ทำภาษาไทยเพี้ยน | เพิ่ม security headers, สร้างโฟลเดอร์ log อัตโนมัติ, ใช้ `EXTR_SKIP`, ใช้ `mb_substr()`, ซ่อน internal error |
| **V15** | **LOW** | Documentation/Seed Credential Mismatch | `README.md`, `setup_db.php`, `schema.sql`, `Database.php` | เอกสารระบุรหัสผ่านตัวอย่างคือ `password123` แต่ bcrypt hash จริงใน DB ตรงกับ **`password`** (พบขณะทดสอบ login ใน Stage 0) | ปรับ `setup_db.php`, `SchemaManager.php`, และ `README.md` ให้ระบุตรงกัน (`password`) |

---

## 5. แผนยกระดับ UI/UX (OpsDeck Design System)
- ถอด **Tailwind CDN** และ CSS แบบ inline-override เดิมทิ้งทั้งหมด
- สร้างระบบดีไซน์ใหม่ `public/assets/css/app.css` ใช้ฟอนต์ `IBM Plex Sans Thai` + `JetBrains Mono`
- **Layout ใหม่ทั้งระบบ:** Sidebar สีเข้ม `#0F172A` คู่กับ Topbar สีขาวสะอาด และพื้นหลัง `#F3F5F7` รองรับ Desktop (`1440px`) และ Mobile Drawer (`390px`)
- **หน้าใหม่ที่จำเป็นต่อ MVP:**
  - `GET/POST /tickets/{id}/edit` — แก้ไขใบงานขณะที่ยังอยู่สถานะ `pending_approval`
  - `GET/POST /profile` & `/profile/password` — แก้ไขชื่อและเปลี่ยนรหัสผ่าน
  - `GET /admin/mail-logs` — ดูประวัติการแจ้งเตือนอีเมลจาก `storage/logs/email.log`
