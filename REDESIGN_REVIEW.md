# 🎨 Redesign Review — Botanical Vet Atelier (Multi-Page MVP)

> **ขอบเขต**: ทำเฉพาะใน `C:\Dreaming\pet-nutrition_sandbox` (ต้นฉบับ `C:\Dreaming\pet-nutrition` ตรง SHA256 `13/13` ไฟล์)  
> **Commits**: `06b18ee` (Redesign ทั้งระบบ + ลบ `assets/css/main.css`), `a0a7843` (แก้บั๊ก `10.0` stepper ถูกตัด และ mobile table blowout บน `guide.php`)  
> **การทดสอบยืนยัน**: `tests/verify_mvp.php` **50 / 50 PASS**, `/pets.php`, `/auth.php`, `/guide.php` -> `200 OK` (strict CSP), `/includes/layout.php` -> `403 Forbidden`, Browser QA 0 console/CSP error & 0 non-2xx

---

## 1. สิ่งที่เปลี่ยนเชิงโครงสร้าง (Zero Recycled Layout & CSS)

| มิติ | ก่อนแก้ (`main.css` — Sketchbook Single-Page) | หลังแก้ (`studio.css` — Botanical Vet Atelier) |
| :--- | :--- | :--- |
| **จำนวนหน้า (IA)** | หน้าเดียว (`index.php`) + Modal 3 ตัว (`login`, `register`, `mypets`) | **4 หน้า MVP จริง** ผ่าน shared shell [includes/layout.php](file:///C:/Dreaming/pet-nutrition_sandbox/includes/layout.php): `index.php` (คำนวณ), `pets.php` (สมุดสัตว์เลี้ยง + filter + live KPI), `auth.php` (เข้าสู่ระบบ/สมัครสมาชิก), `guide.php` (อ้างอิง AAFCO/NRC) |
| **Navigation** | Top Header Bar ปุ่มลอยขวา | **Desktop**: Left Sidebar Rail `240px` / **Mobile**: Slim Top Bar `56px` + Fixed Bottom Tab Bar `64px` (4 แท็บกดง่ายด้วยนิ้วโป้ง) |
| **Layout เครื่องคำนวณ** | 2 คอลัมน์ (ซ้ายฟอร์มยาว / ขวาการ์ดสรุป) | **Top Live Feeding Prescription Hero** (โชว์ KPI + **SVG 24-hour proportional meal timeline**) + **Desktop 3-Col Control Deck** / **Mobile 3-Step Stepper** |
| **Visual Language & Type** | พื้นครีมลายรอยเท้า ขอบหมึกหนา `#3D3530` ฟอนต์ `Mali` + `IBM Plex Sans Thai` | คลินิกทันสมัยโทน Botanical Sage (`#F6F7F4`, `#FFFFFF`, `#1D6B52`, `#B85D1F`, `#255D82`) เส้น hairline `1px`, ไม่มีลาย/ขอบการ์ตูนหนา ฟอนต์ `Outfit` (tabular nums) + `Noto Sans Thai` |
| **CSS File** | `assets/css/main.css` (ถูกลบแล้ว) | `assets/css/studio.css` (เขียนใหม่ทั้งหมด 100%, Mobile-First) |

---

## 2. เปรียบเทียบ Before vs After (จาก Screenshot จริง)

### Desktop (`1280x800`)
- **Before** (`before_desktop.png`): การ์ดซ้ายยาวลงข้างล่าง ทำให้ส่วนที่ 2 (`อาหาร`) และ 3 (`มื้ออาหาร`) ตกขอบล่าง ส่วนฝั่งขวามีพื้นที่ว่างเหลือ
- **After** (`after_desktop.png`): เห็น **Prescription Hero + กราฟ 24 ชม. + ปุ่มบันทึก/ล้างค่า** เต็มตาเหนือ fold และเห็นครบทั้ง **3 แผงตั้งค่า** (`1. โปรไฟล์สัตว์เลี้ยง`, `2. อาหารและพลังงาน`, `3. จัดตารางมื้ออาหาร`) พร้อมกันโดยไม่ต้องสลับไปมา

### Mobile (`375x812`)
- **Before** (`before_mobile.png`): ฟอร์มยาวเรียงต่อกันหน้าเดียว ไม่มี navigation หลักด้านล่าง และต้องกด `ดูแผน ↓` เพื่อเลื่อนไปดูกราฟ/พลังงานเต็ม
- **After** (`after_mobile.png`, `after_mobile_step2.png`, `after_guide_mobile.png`):
  - บน `index.php` เห็นผลคำนวณ + ไทม์ไลน์ 24 ชม. + ปุ่มบันทึกอยู่ด้านบนทันที และแยกฟอร์มเป็น 3 แท็บ (`1. ข้อมูลน้อง`, `2. อาหาร`, `3. มื้ออาหาร`) ทำให้ไม่ต้องเลื่อนไกล
  - มี Fixed Bottom Tab Bar 4 หน้าสลับใช้งานเหมือนแอปจริง
  - หลังแก้ `a0a7843`: หน้า `guide.php` ไม่มี horizontal page overflow แล้ว (`html/body/main = 360px <= 375px`, `.guide-card = 328px`, `.table-scroll = 294.4px` เลื่อนตารางเฉพาะภายในกล่อง)

---

## 3. วิจารณ์ตัวเองตรงๆ (Honest Self-Critique)

### สิ่งที่ดีขึ้นจริง
1. **Information Architecture เป็น MVP จริงขึ้นชัดเจน**: แยก `pets.php`, `auth.php`, `guide.php` มี URL จริง, รองรับ deep-link `index.php?pet_id=N` และใน `pets.php` คำนวณ `อาหาร/วัน`, `น้ำดื่ม/วัน`, `DER` สดจาก backend Single Source of Truth แทนที่จะโชว์แค่ข้อความดิบใน Modal
2. **กราฟไทม์ไลน์ 24 ชม. (CSP-safe SVG)**: อ่านช่วงห่างมื้ออาหารเข้าใจเร็วกว่าแถวข้อความล้วนๆ และสลับสีตามชนิดสัตว์ (เขียวป่า/น้ำเงินโคบอลต์)
3. **Desktop Scannability & Mobile Ergonomics**: บน Desktop เห็นทั้ง 3 หมวดตั้งค่าพร้อมกัน; บน Mobile แท็บนำทางล่างกดด้วยนิ้วโป้งสะดวกกว่า Header ขวาบนเดิมมาก
4. **ความละเอียดของ QA จับบั๊กจริงได้ 2 จุด**: Screenshot ทำให้เห็น `10.0` ถูกตัดใน 3-col deck และ Mobile Browser QA จับ table blowout บน `guide.php` ได้ทันที ซึ่งทั้งคู่ถูกแก้และตรวจซ้ำผ่านแล้ว (`a0a7843`)

### จุดที่ยังไม่สมบูรณ์ / Trade-offs ที่ควรรู้
1. **สูญเสียความน่ารัก/เอกลักษณ์ "ดินสอเทียน + รอยเท้า"**: เวอร์ชัน Botanical Vet Atelier ดูน่าเชื่อถือและเป็นระบบมากกว่า แต่ความขี้เล่น/อารมณ์ Pet-friendly ลดลงจากเวอร์ชันดินสอเทียนเดิม
2. **Above-the-fold ของ Panel 1 บน Desktop (`1280x800`) ยังตัดแถว `ช่วงวัย` ครึ่งหนึ่ง**: เพราะการซ้อน `ชื่อน้อง` + `น้ำหนัก` เต็มความกว้างใน Panel 1 (เพื่อแก้ `10.0` โดนตัด) ทำให้ Panel 1 สูงขึ้น — ถ้าปรับให้ `Prescription Hero` กะทัดรัดลง ~30–40px จะเห็นปุ่ม `ช่วงวัย` ครบเต็มใบโดยไม่ต้องเลื่อน
3. **ตารางบน `guide.php` มือถือต้องปัดแนวนอนในกล่อง**: คอลัมน์ `ตัวคูณ` โผล่แค่บางส่วนก่อนเลื่อน (`2.`), แม้หน้าเว็บไม่ล้นแล้ว แต่ถ้าจะให้ UX มือถือดีขึ้นอีก ควรเปลี่ยนตารางอ้างอิงเป็น card list บนจอ `<640px`
4. **`pets.php` ยิง `calculate` ทีละตัวแบบ N+1**: ปัจจุบันใช้ `Promise.all` เรียก `api.php?action=calculate` ตามจำนวนสัตว์เลี้ยง เพื่อไม่เขียนสูตรซ้ำใน JS — ถ้าผู้ใช้มี 20+ ตัว ควรเพิ่ม field คำนวณสำเร็จรูปมากับ `api.php?action=get_pets` โดยตรง
5. **ความรู้สึกตอนสลับหน้า (full reload)**: เป็น Multi-page PHP จริง จึงมีจังหวะโหลดหน้าใหม่สั้นๆ (เห็นได้จาก `after_pets_desktop.png` ที่แคปทันจังหวะ `กำลังโหลด...`) ควรใส่ skeleton placeholder เล็กๆ ใน `pets.php` เพื่อไม่ให้จอโล่งระหว่าง fetch
