# OpsDeck — Smart IT & Facility Helpdesk

ระบบบริหารจัดการงานแจ้งซ่อมฝ่ายไอทีและงานอาคารแบบครบวงจร พัฒนาด้วย **Custom OOP PHP 8.2+ (ไม่ใช้ Framework)** ตามสถาปัตยกรรม **MVC + Service Layer (State Machine) + Repository Pattern + Event Observer** รองรับ 3 บทบาท (**User / Technician / Admin**) พร้อมฐานข้อมูล **MariaDB/MySQL** และ **SQLite Auto-Fallback**

---

## Key Features

- **9-Stage SLA Workflow:** ควบคุมสถานะใบงานด้วย PHP Backed Enum & State Machine (`pending_approval` → `approved` → `assigned` → `en_route` → `in_progress` → `waiting_parts` → `resolved` → `closed` / `cancelled`)
- **3 Role Workspaces:**
  - **User Portal:** เปิดใบแจ้งซ่อม, แนบไฟล์ (JPG/PNG/GIF/WEBP/PDF), แก้ไขใบงานขณะรออนุมัติ (`/tickets/{id}/edit`), ติดตามไทม์ไลน์, สื่อสารผ่านคอมเมนต์, ยกเลิกคำขอ, ตรวจรับและให้คะแนน 1–5 ดาว
  - **Technician Console:** ดูคิวงานจัดเรียงตาม SLA/ความเร่งด่วน, อัปเดตสถานะหน้างาน, ขอเบิกอะไหล่จากคลัง, บันทึกสาเหตุ/วิธีแก้/ชั่วโมงทำงานจริง และส่งมอบงาน
  - **Admin Dispatcher Console:** Dashboard สรุป KPI (SLA Compliance %, MTTR, CSAT) พร้อม Chart.js, คัดกรองและจ่ายงานช่าง, อนุมัติเบิกอะไหล่ (ตัดสต็อกแบบ Atomic), จัดการคลังอะไหล่/หมวดหมู่/ผู้ใช้งาน, และดูประวัติอีเมล (`/admin/mail-logs`)
- **Account Management:** หน้าโปรไฟล์ส่วนตัวและเปลี่ยนรหัสผ่าน (`/profile`)
- **OpsDeck UI Design System:** ออกแบบด้วย CSS ระบบตัวเอง (`public/assets/css/app.css`, zero Tailwind CDN) และ JavaScript แบบ `data-*` event delegation รองรับ Desktop & Mobile Drawer ไม่มี horizontal overflow

```mermaid
flowchart LR
    A["pending_approval"] --> B["approved"]
    A --> C["assigned"]
    A --> X["cancelled"]
    B --> C
    B --> X
    C --> D["en_route"]
    C --> E["in_progress"]
    C --> X
    D --> E
    D --> F["waiting_parts"]
    E --> F
    F --> E
    E --> G["resolved"]
    F --> G
    G -->|"Confirm & Rate"| H["closed"]
    G -->|"Reject"| E
```

---

## Security Hardening

- **Authorization & IDOR Prevention:** รวมสิทธิ์ไว้ที่เดียว (`TicketStatusService::canViewTicket()` / `canCommentOnTicket()`) และ `TechnicianController::findAuthorizedJob()` ป้องกันการเข้าดู/แก้ไข/ปิดงานข้ามผู้ใช้หรือยึดใบงานที่ยังไม่ได้มอบหมาย
- **CSRF & Safe Logout:** ป้องกัน CSRF ทุก route ที่เปลี่ยนข้อมูลรวมถึง `PATCH /api/tickets/{id}/status` (ตอบ `419`) และเปลี่ยน `/logout` เป็น `POST`
- **XSS Protection:** Escape ทุก output ด้วย `e()`, ลบ inline `onclick` ทั้งหมดออกและเปลี่ยนไปใช้ `data-*` attributes
- **Session & Auth Hardening:** `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` หลัง login, หมุน CSRF token และ Login Rate Limiter (5 ครั้ง / 5 นาที)
- **Upload & Path Traversal Safety:** `/uploads/*` ต้องล็อกอินก่อนเข้าถึง, ตรวจชื่อไฟล์ด้วย regex + `realpath()`, ส่ง `X-Content-Type-Options: nosniff` และตรวจ MIME จริงด้วย `finfo`
- **Atomic Inventory Deduction:** ตัดสต็อกอะไหล่ด้วยเงื่อนไขระดับ SQL (`WHERE stock_quantity >= :qty`) ป้องกัน race condition
- **Security Headers & Open-Redirect Guard:** ส่ง `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy` และตรวจ redirect ด้วย `Response::isSafeRedirectPath()`

---

## Database Schema (9 Tables — Single Source of Truth)

`src/Core/SchemaManager.php` ดูแล migration และ seed data ให้สอดคล้องกันทั้ง **MariaDB/MySQL** (`schema.sql`) และ **SQLite**:

1. `users` — บัญชีผู้ใช้และบทบาท (`user`, `technician`, `admin`)
2. `categories` — หมวดหมู่งานซ่อม
3. `spare_parts` — คลังอะไหล่และราคาต่อหน่วย
4. `tickets` — ใบแจ้งซ่อม, สถานะ, ความเร่งด่วน และ `sla_due_at`
5. `ticket_repair_logs` — สาเหตุ วิธีแก้ ชั่วโมงจริง และไฟล์หลักฐานหลังซ่อม
6. `ticket_parts_used` — คำขอและประวัติการเบิกใช้อะไหล่
7. `status_logs` — Audit trail ทุกการเปลี่ยนสถานะ
8. `comments` — ข้อความและไฟล์แนบในใบงาน
9. `ratings` — คะแนนความพึงพอใจ (1–5) และข้อเสนอแนะ

---

## Screenshots (Before vs After OpsDeck Redesign)

| View | Before | After |
|---|---|---|
| User Dashboard (Desktop) | [before/02-user-dashboard-desktop.png](docs/screenshots/before/02-user-dashboard-desktop.png) | [after/02-user-dashboard-desktop.png](docs/screenshots/after/02-user-dashboard-desktop.png) |
| User Dashboard (Mobile 390×844) | [before/03-user-dashboard-mobile.png](docs/screenshots/before/03-user-dashboard-mobile.png) | [after/03-user-dashboard-mobile.png](docs/screenshots/after/03-user-dashboard-mobile.png) |
| Admin Dashboard (Desktop) | [before/04-admin-dashboard-desktop.png](docs/screenshots/before/04-admin-dashboard-desktop.png) | [after/04-admin-dashboard-desktop.png](docs/screenshots/after/04-admin-dashboard-desktop.png) |
| Technician Dashboard (Desktop) | — | [after/05-tech-dashboard-desktop.png](docs/screenshots/after/05-tech-dashboard-desktop.png) |
| Ticket Detail Closed (Desktop) | — | [after/06-ticket-detail-desktop.png](docs/screenshots/after/06-ticket-detail-desktop.png) |

---

## Quick Start (Localhost)

### 1. ตั้งค่า `.env`
```env
APP_ENV=local
APP_URL=http://127.0.0.1:8088
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk_sandbox
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
```
*(หากต้องการใช้ SQLite ทันทีโดยไม่เปิด MySQL ให้ตั้ง `DB_CONNECTION=sqlite`)*

### 2. สร้างฐานข้อมูลและ Import Seed Data
```powershell
C:\xampp\php\php.exe setup_db.php
```

### 3. เปิด Local Dev Server
```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8088 -t public
```
เปิดเบราว์เซอร์ไปที่ `http://127.0.0.1:8088`

### Demo Accounts (รหัสผ่านทุกบัญชี: `password`)

| Role | Email |
|---|---|
| Admin | `admin@helpdesk.local` |
| Technician | `tech1@helpdesk.local` / `tech2@helpdesk.local` |
| User | `user@helpdesk.local` / `anan@helpdesk.local` |

---

## Verification & Tests

```powershell
# 1. ทดสอบวงจรชีวิต Backend (State Machine + Parts + Reject + Close/Rate)
C:\xampp\php\php.exe test_app.php

# 2. ทดสอบ Security & API Regression Suite (33 assertions บน localhost)
C:\xampp\php\php.exe tests\security_and_api_test.php
```

รายละเอียดการตรวจสอบทั้งหมดดูได้ที่ [STAGE1_AUDIT.md](STAGE1_AUDIT.md) และ [REPORT.md](REPORT.md)
