# Stage 4 — Final Engineering, Security & UI/UX Report

> **โปรเจกต์:** Smart IT & Facility Helpdesk (`Helpdesk--main` — OpsDeck Redesign)
> **Sandbox Path:** `C:\Dreaming\Helpdesk--main`
> **ฐานข้อมูลทดสอบ:** MariaDB 10.11.19 (`helpdesk_sandbox`) + SQLite in-memory check
> **Runtime:** XAMPP PHP 8.5.13 (`C:\xampp\php\php.exe -S 127.0.0.1:8088 -t public`)
> **ขอบเขต (Scope Adaptation):** ข้อความต้นทางบางส่วนมีเทมเพลตอ้างถึง `pet-nutrition_sandbox` และฟีเจอร์เครื่องคำนวณโภชนาการสัตว์จากงานก่อนหน้า แต่ repository และโฟลเดอร์เป้าหมายที่ระบุคือ **`Helpdesk--main`** ดังนั้นงานทั้งหมดจึงทำเฉพาะภายใน `C:\Dreaming\Helpdesk--main` และไม่ได้แก้ไขไฟล์ใดๆ ภายนอกโฟลเดอร์นี้

---

## 1. Executive Summary

- **สถาปัตยกรรม:** คง **Vanilla OOP PHP 8.2+ (MVC + Repository + Service + Event Observer + PDO)** และจัดให้เหลือ **Single Source of Truth** ผ่าน `src/Core/SchemaManager.php` แทนการฮาร์ดโค้ด SQL ซ้ำสองที่
- **ความปลอดภัย:** ตรวจพบ **15 ช่องโหว่/ข้อบกพร่อง (`V1`–`V15`)** ตั้งแต่ระดับ Critical (IDOR, State-Machine Bypass) ถึง Low (Password mismatch ในเอกสาร) และแก้ไขครบทั้งหมด พร้อมผ่าน **Security & API Regression Suite 33/33 (100%)** บน `http://127.0.0.1:8088`
- **ฟีเจอร์ MVP ที่เพิ่มใหม่:** หน้าแก้ไขใบงาน (`/tickets/{id}/edit`), หน้าโปรไฟล์และเปลี่ยนรหัสผ่าน (`/profile`), หน้าดูประวัติอีเมลสำหรับ Admin (`/admin/mail-logs`), และ Rate Limiting กัน Brute-Force
- **UI/UX Redesign:** ยกเครื่องระบบหน้าบ้านใหม่ทั้งหมดเป็นดีไซน์ซิสเต็ม **OpsDeck** (`public/assets/css/app.css` + declarative `data-*` JS) ถอด Tailwind CDN และ inline `onclick` ออก 100%
- **E2E Testing จริงบน Browser:** ผ่านครบทั้ง 3 บทบาท (`User`, `Technician`, `Admin`) บน Desktop (`1440×900`) และ Mobile (`390×844`) — **Console Errors: 0 / Network Errors (HTTP ≥ 400): 0**

---

## 2. Architecture Decision & Lessons Learned (Work vs ไม่ Work)

### การตัดสินใจ: คง Vanilla OOP PHP + PDO แทนการย้าย Framework
- **ทำไมไม่ย้าย Laravel/Slim:** โค้ดเดิมมีโครง PSR-4 แยกชั้น (`Controllers` → `Services` → `Repositories` → `Database`) และ Enum/Observer ชัดเจนอยู่แล้ว การย้าย Framework จะต้องเขียนใหม่ 40+ ไฟล์และเพิ่มความเสี่ยง Regression โดยไม่ได้แก้ Logic/IDOR แทนเรา
- **สิ่งที่ทำเพิ่ม:** รวม schema & migration ไว้ที่ `SchemaManager.php`, แยก Authorization เป็น Single Source of Truth (`TicketStatusService::canViewTicket()` / `canCommentOnTicket()`), และแยก `DomainException` จาก internal error

### สิ่งที่ลองแล้ว Work vs ติดปัญหา (และวิธีแก้)

| ประเด็น | สิ่งที่พบ | วิธีแก้ / ผลลัพธ์ |
|---|---|---|
| WinGet PHP 8.4 vs XAMPP PHP 8.5 | WinGet `php` ไม่มี `pdo_mysql` ทำให้ต่อ MariaDB ไม่ได้ | ใช้ `C:\xampp\php\php.exe` (PHP 8.5.13 ที่มี `pdo_mysql`, `pdo_sqlite`, `fileinfo`) |
| Password Mismatch (`V15`) | `README.md` และ `setup_db.php` บอกรหัสผ่านตัวอย่างคือ `password123` แต่ bcrypt hash จริงใน `schema.sql` ตรงกับ **`password`** | ตรวจพบขณะทดสอบ Login ใน Stage 0 และปรับเอกสาร + `setup_db.php` + `SchemaManager.php` ให้ตรงกัน |
| SQLite `TIMESTAMPDIFF` Crash | `TicketRepository::getAverageResolutionTimeHours()` ใช้ฟังก์ชันเฉพาะ MySQL | เพิ่ม branch SQLite ใช้ `julianday()` — ตรวจเทียบผลลัพธ์ MTTR ได้ **`47 ชม.`** ตรงกันทั้ง MariaDB และ SQLite |
| `Config::load()` Env Precedence | `.env` ทับค่า environment variable ที่ส่งจาก CLI (`DB_CONNECTION=sqlite`) | ทดสอบ SQLite migration & MTTR ตรงผ่าน `SchemaManager::migrateSqlite()` บน `sqlite::memory:` (บันทึกเป็น backlog ปรับลำดับ env ใน Production) |
| Tailwind CDN & Inline `onclick` | เสี่ยง XSS attribute breakout และพึ่งพา CDN ภายนอกหนัก | เขียน `app.css` เอง (~900 บรรทัด) และย้าย interaction ทั้งหมดไปใช้ `data-*` event delegation ใน `app.js` |

---

## 3. ตารางช่องโหว่และความปลอดภัย (Before vs After + Test Evidence)

| ID | ระดับ | ปัญหา (ก่อนแก้) | การแก้ไข (หลังแก้) | หลักฐานการทดสอบ (`tests/security_and_api_test.php`) |
|---|---|---|---|---|
| **V1** | CRITICAL | `GET /api/tickets/{id}` ไม่ตรวจ Auth/สิทธิ์ (Unauthenticated IDOR) | ใส่ `AuthMiddleware` + `canViewTicket()` (403 หากไม่ใช่เจ้าของ/ช่างที่ได้รับมอบหมาย) | `[PASS] 3b. HTTP 401`, `[PASS] 6a. IDOR User4 GET /api/tickets/2 -> 403` |
| **V2** | CRITICAL | `POST /tickets/{id}/comments` คอมเมนต์/อัปโหลดข้าม user ได้ | ตรวจ `canCommentOnTicket()` ก่อนบันทึกข้อความและไฟล์ | `[PASS] 6c. comments before=0 after=0` |
| **V3** | CRITICAL | Technician IDOR + `resolveTicketWithLog()` ข้าม State Machine | เพิ่ม `findAuthorizedJob()` ใน `TechnicianController` + ตรวจ State & Permission ใน Service | `[PASS] 7a. HTTP 302`, `[PASS] 7b. ticket #2 status=assigned` |
| **V4** | HIGH | ช่างเข้ายึดใบงานที่ยังไม่มอบหมาย (`technician_id IS NULL`) | บังคับ `empty($ticket['technician_id'])` ปฏิเสธทันที | `[PASS] 7c. ticket #1 status=pending_approval` |
| **V5** | HIGH | `PATCH /api/tickets/{id}/status` ไม่มี CSRF + `GET /logout` | บังคับ `AuthMiddleware` + `CsrfMiddleware` และเปลี่ยน `/logout` เป็น `POST` | `[PASS] 8a. HTTP 419`, `[PASS] 8b. HTTP 302`, `[PASS] 8c. GET /logout -> 404` |
| **V6** | HIGH | Stored XSS ผ่าน inline `onclick` และ escape ไม่ครบ | ลบ inline `onclick` ทั้งหมด ใช้ `data-*` + `e()` ทุกจุด | `[PASS] 11a`, `[PASS] 11b` + Browser E2E Ticket `#8` ไม่มี JS alert |
| **V7** | HIGH | Reflected XSS ในหน้า 404 | แยก `views/errors/404.php` และ escape `$requestUri` ด้วย `e()` | `[PASS] 4a. HTTP 404`, `[PASS] 4b. no raw <script> tag` |
| **V8** | HIGH | เปิด `/uploads/` แบบไม่ Auth + ตรวจไฟล์แค่นามสกุล | บังคับ `Auth::check()`, regex ชื่อไฟล์, `realpath()`, `nosniff`, `finfo` MIME allowlist (JPG/PNG/GIF/WEBP/PDF), ชื่อไฟล์สุ่ม `random_bytes(16)` | `[PASS] 3d. Unauth GET /uploads/* -> 302` |
| **V9** | HIGH | Open Redirect ผ่าน `HTTP_REFERER` และ `intended_url` | สร้าง `Response::isSafeRedirectPath()` อนุญาตเฉพาะ local path / same-origin | `[PASS] 9. Location=/` (ไม่ไป `evil.example`) |
| **V10** | HIGH | Input validation อ่อน (ค่าติดลบ, อีเมลมั่ว, รหัสผ่านสั้น) | เพิ่ม validation ทุก endpoint (email, password ≥ 8, stock/price ≥ 0, hours 0.1–500, category/enum allowlist) | `[PASS] 10a. parts 7->7`, `[PASS] 10b. HTTP 400`, `[PASS] 10c. users 5->5` |
| **V11** | HIGH | `TIMESTAMPDIFF` พังบน SQLite + dynamic column update | `SchemaManager`, driver-aware MTTR, allowlist คอลัมน์ใน `TicketRepository::update()`, bound params | ตรวจรัน SQLite MTTR = `47` ชม. ตรง MariaDB |
| **V12** | MEDIUM | Session Fixation, ขาด Cookie Flags, ไม่มี Rate Limit | `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)`, CSRF rotation, rate limit 5 ครั้ง/5 นาที | `[PASS] 2a`, `2b`, `2d`, `5b. locked on 6th attempt` |
| **V13** | MEDIUM | TOCTOU Stock Race & assign งานที่ปิดแล้วได้ | `decreaseStockAtomic()` (`WHERE stock_quantity >= :qty`) + state guard ใน `assignTechnician()` | E2E Turn 4 อนุมัติเบิกอะไหล่ Ticket `#5` ตัดสต็อก `12 -> 11` ถูกต้อง |
| **V14** | MEDIUM | Error/Config Exposure & Hygiene | Security headers (`X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`), `EXTR_SKIP`, auto-create `storage/logs`, `mb_substr()`, ซ่อน internal exception | `[PASS] 1a`, `1b`, `1c` + mail logs ทำงานโดยไม่พัง |
| **V15** | LOW | Demo password ในเอกสารไม่ตรง bcrypt hash จริง | แก้ `README.md`, `setup_db.php`, `SchemaManager.php` ให้ตรงกัน (`password`) | ทดสอบ login ทุกบทบาทผ่านทั้ง curl และ Browser |

**สรุปผล Automated Security Suite:** **`33 PASSED / 0 FAILED`** (รันซ้ำได้ด้วย `C:\xampp\php\php.exe tests/security_and_api_test.php`)

---

## 4. ตารางผลการทดสอบ E2E และปุ่มทั้งหมด (Real Browser Testing)

| Flow / หน้า / ปุ่มที่กดทดสอบ | Viewport | ผลลัพธ์ | หมายเหตุ |
|---|---|---|---|
| Register บัญชีใหม่ (`tester@helpdesk.local` / `TestPass123!`) | Desktop 1440×900 | **PASS** | redirect `/dashboard` พร้อม flash สำเร็จ |
| Profile Update (`/profile` แก้ชื่อ) | Desktop 1440×900 | **PASS** | ชื่ออัปเดตทั้ง input, sidebar และ topbar |
| Login รหัสผ่านผิด (`wrongpassword123`) | Desktop 1440×900 | **PASS** | แสดง error alert ไม่ยอมเข้า |
| Logout (`POST /logout` ใน sidebar) | Desktop 1440×900 | **PASS** | ป้องกัน CSRF logout และกลับ `/login` |
| User Dashboard — Filter tabs (`รออนุมัติ`, `รออะไหล่`, `ทั้งหมด`) & Live Search | Desktop 1440×900 | **PASS** | กรองรายการทันทีโดยไม่ reload หน้า |
| User Create Ticket + XSS Payload (`<b>Bold</b> <script>alert(1)</script>`) | Desktop 1440×900 | **PASS** | ไม่มี JS dialog และ escape ข้อความตรงตัว |
| User Edit Ticket (`/tickets/8/edit`) | Desktop 1440×900 | **PASS** | แก้ไขสถานที่ได้ขณะที่อยู่สถานะ `pending_approval` |
| User Add Comment & Cancel Ticket modal | Desktop 1440×900 | **PASS** | สถานะเปลี่ยนเป็น `cancelled` |
| Mobile Sidebar Drawer (Hamburger open/close) & Overflow Check | Mobile 390×844 | **PASS** | `body` กว้าง `375.2px ≤ 390px`, **ไม่มี horizontal overflow** |
| Admin Dashboard KPIs + Chart.js (Doughnut & Bar) | Desktop 1440×900 | **PASS** | กราฟทั้ง 2 ตัว render สมบูรณ์ (`506.4×280px`) |
| Admin Tickets — Approve `#1` & Assign modal (`data-*`) | Desktop 1440×900 | **PASS** | XSS Ticket `#8` ปลอดภัย, มอบหมายให้ช่างสมชายสำเร็จ |
| Admin Parts Requests — Approve `#5` (`SSD-500G-M2`) | Desktop 1440×900 | **PASS** | ตัดสต็อก `12 → 11` อัตโนมัติ |
| Admin Inventory CRUD (Add → Edit modal → Delete confirm) | Desktop 1440×900 | **PASS** | ครบทุกปุ่มและ confirm dialog |
| Admin Categories CRUD (Add → Edit modal → Delete confirm) | Desktop 1440×900 | **PASS** | ครบทุกปุ่มและ confirm dialog |
| Admin Users Delete (`tester@helpdesk.local`) | Desktop 1440×900 | **PASS** | ลบบัญชีทดสอบเรียบร้อย |
| Admin Mail Logs (`/admin/mail-logs`) | Desktop 1440×900 | **PASS** | แสดงบันทึกอีเมลจริง `26 รายการ` |
| Tech Full Lifecycle `#1` (`en_route` → `in_progress` → request part → `waiting_parts` → `in_progress` → close modal `1.5` ชม. → comment) | Desktop 1440×900 | **PASS** | ทุก transition ผ่าน State Machine และบันทึก repair log ครบ |
| User Confirm Close & 5-Star Rating (`#1`) | Desktop 1440×900 | **PASS** | Stepper ครบ 6 ขั้น, คะแนน `5 / 5` + feedback + timeline แสดงครบ |
| Console Errors / Network Errors (`status >= 400`) | ทุกหน้า | **PASS** | 0 Console Error / 0 Network Error |
| ภาพแคปหน้า `/login` (Before & After) | Desktop 1440×900 | **Blocked (Host Policy)** | Host security policy ซ่อนภาพหน้าจอที่มีช่อง password (ตรวจสอบ DOM/flow จริงครบแล้ว) |

---

## 5. Before vs After UI/UX Self-Critique (จากภาพจริงที่ตรวจสอบด้วย `read_file`)

### หลักฐานภาพแคปหน้าจอ
- **User Dashboard (Desktop 1440×900):** `docs/screenshots/before/02-user-dashboard-desktop.png` → `docs/screenshots/after/02-user-dashboard-desktop.png`
- **User Dashboard (Mobile 390×844):** `docs/screenshots/before/03-user-dashboard-mobile.png` → `docs/screenshots/after/03-user-dashboard-mobile.png`
- **Admin Dashboard (Desktop 1440×900):** `docs/screenshots/before/04-admin-dashboard-desktop.png` → `docs/screenshots/after/04-admin-dashboard-desktop.png`
- **Technician Dashboard (Desktop 1440×900):** `docs/screenshots/after/05-tech-dashboard-desktop.png`
- **Ticket Detail Closed View (Desktop 1440×900):** `docs/screenshots/after/06-ticket-detail-desktop.png`

### วิจารณ์ตรงไปตรงมา — ดีขึ้นตรงไหนจริง
1. **Mobile Usability (`390×844`) — ดีขึ้นชัดเจนที่สุด:** หน้าเดิมมี navbar ล้นขอบขวาจนคำว่า `ออกจากระบบ` ถูกตัดและเกิดแถบเลื่อนแนวนอนทั้งหน้า หลัง redesign ย้ายเมนูเข้า hamburger slide-over drawer ทำให้ใช้งานบนมือถือได้จริงโดยไม่มี overflow
2. **Visual Hierarchy & Calm Chrome:** หน้าเดิมใช้ banner สีม่วง/น้ำเงินเข้มแบบ gradient ใหญ่กินพื้นที่ด้านบนและแย่งสายตาจากข้อมูลงาน หลังเปลี่ยนเป็น **OpsDeck** (`#0F172A` sidebar + `#FFFFFF` surface + `#0D9488` teal accent เดียว) ตัวเลข KPI, สถานะ และตารางอ่านง่ายขึ้นและดูเป็นซอฟต์แวร์องค์กรจริง
3. **Consistency ของกราฟและตาราง:** Doughnut และ Bar chart ใน Admin Dashboard ใช้ชุดสีเดียวกับระบบ (`#0D9488`, `#0F172A`, `#2563EB`, `#D97706`) แทนสีสดที่ขัดกันในเวอร์ชันเดิม และตารางมีปุ่ม `แก้ไข` ปรากฏเฉพาะงานที่ยังแก้ได้จริง (`#1`)

### จุดเล็กที่ยังปรับต่อได้ (Honest Minor Polish)
- **หัวข้อซ้ำกันระหว่าง Topbar กับ `<h1>`:** ในบางหน้าเช่น `งานแจ้งซ่อมของฉัน` และ `คิวงานช่างเทคนิค` ข้อความใน Topbar ซ้ำกับ `<h1>` ใต้ Topbar — สามารถเปลี่ยน Topbar เป็น breadcrumb (เช่น `ผู้แจ้งซ่อม / รายการแจ้งซ่อม`) เพื่อให้ข้อมูลไม่ซ้ำ
- **ความหมายของตัวเลข `"กำลังดำเนินการ"` ในหน้า Technician:** การ์ด KPI นับเฉพาะ `en_route + in_progress` (ได้ `1`) แต่แท็บกรองชื่อเดียวกันนับรวม `assigned + en_route + in_progress` (ได้ `3`) — ควรแยกชื่อป้ายให้ตรงนิยามกันชัดเจน

---

## 6. สิ่งที่ยังเหลือค้างก่อนขึ้น Production จริง

1. **HTTPS & HSTS + Strict CSP:** เปิด `HTTPS`, เพิ่ม `Strict-Transport-Security`, self-host `Chart.js` และ Google Fonts เพื่อตั้ง `Content-Security-Policy` แบบไม่มี inline script
2. **Real SMTP Credentials:** เปลี่ยน `MAIL_MAILER=log` เป็น SMTP จริงผ่าน secret manager และเปิด TLS certificate verification ตามค่าเริ่มต้น
3. **Environment Variable Precedence:** ปรับ `Config::load()` ให้เคารพ OS/container env vars ก่อนค่าใน `.env`
4. **Distributed Rate Limiter:** ย้าย rate limit จากไฟล์ `storage/logs/rate_limit.json` ไป Redis หรือตาราง DB พร้อม cleanup job
5. **Pagination & Query Optimization:** เพิ่ม pagination ใน `/admin/tickets`, `/admin/mail-logs`, `/dashboard` เมื่อปริมาณใบงานเกินหลักพันรายการ
6. **Automated Backup & CI Pipeline:** เพิ่ม GitHub Actions รัน `php -l`, `test_app.php`, และ `tests/security_and_api_test.php` ทุก PR พร้อมตั้ง backup ฐานข้อมูลอัตโนมัติ
