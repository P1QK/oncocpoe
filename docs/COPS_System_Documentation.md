# เอกสารงานพัฒนาระบบ COPS (Chemotherapy Ordering & Preparation System)

> **ชื่อระบบ:** COPS™ Oncology — ระบบบริหารจัดการคำสั่งใช้ยา การเตรียมยา และการบริหารยาเคมีบำบัดชนิดฉีด  
> **หน่วยงาน:** Sterile Products Pharmacy Service, SPR Hospital  
> **เทคโนโลยีหลัก:** Laravel 12 (PHP 8.3.30 / MAMP), MySQL (`oncospr`), Bootstrap 5, JavaScript (ES6 / Fetch AJAX), JsBarcode  
> **อัปเดตล่าสุด:** 6 ธันวาคม 2026 (Version 4.2)

---

## 1. ภาพรวมและวัตถุประสงค์ของระบบ (System Overview)

ระบบ **COPS (Chemotherapy Ordering & Preparation System)** พัฒนาขึ้นเพื่อยกระดับความปลอดภัยด้านยาเคมีบำบัดชนิดฉีด (High-Alert Medications) ครอบคลุมกระบวนการทำงานแบบครบวงจรตั้งแต่:

1. **แพทย์ (Doctor Ordering):** เลือกสูตรยา (Regimen) หรือสั่งยาแบบอิสระ, คำนวณ BSA (Mosteller) & GFR (Cockcroft-Gault), ปรับลดขนาดยาแบบทั้งสูตรหรือแยกเฉพาะรายตัวพร้อมเหตุผลทางคลินิก, ปัดขนาดยาแบบ Clinical Dose Banding, ตรวจสอบประวัติ Cycle อัตโนมัติ, และสั่งใช้ Pre-medication / Pre-hydration
2. **เภสัชกร (Pharmacist Verification & Preparation):** รับคำสั่งใช้ยาแบบ Real-time, ตรวจสอบคำสั่งและกำหนดลำดับการให้ยา, ยืนยันรับคำสั่ง (Confirm) พร้อมแตกคำสั่งใช้ยาออกเป็นตารางรายวัน (`onc_dayrecord`), พิมพ์ใบจัดยา Working Formula (A5 แนวนอน) และสติกเกอร์ยาเคมีบำบัดขนาดมาตรฐาน 9 × 7 cm พร้อม Barcode `or_id` และลำดับการให้ยา `1/3, 2/3, 3/3`
3. **พยาบาล (Nurse Administration):** ตรวจสอบรายการยาที่ต้องให้ตรงวัน (ไม่ปะปนกับวันถัดไป) จัดกลุ่มตามผู้ป่วย (HN & ชื่อ-นามสกุล) แสดงลำดับการทำงานจริง (**Pre-medication → Pre-hydration → Chemotherapy**), ข้อควรระวัง High-Alert และยืนยันการบริหารยา (5 Rights)
4. **ผู้ดูแลระบบ (Admin & Superadmin):** จัดการฐานข้อมูลยาเคมีบำบัด (`medcyto`), สูตรยาเคมีบำบัดมาตรฐาน (`reg_h` / `reg_d`) พร้อมลำดับการให้ยาอัตโนมัติ, และบัญชีผู้ใช้งาน (`onc_users`)

---

## 2. สถาปัตยกรรมระบบและสิทธิ์การเข้าถึง (Architecture & RBAC)

### 2.1 โครงสร้างทางเทคนิค (Tech Stack)
- **Backend Framework:** Laravel 12 MVC (Controllers + Eloquent Models + Blade Views) — *ไม่ได้ใช้ Livewire*
- **Frontend:** Bootstrap 5.3 + Bootstrap Icons + Sarabun Font + Vanilla JavaScript (ES6 + Fetch API) + JsBarcode (CODE 128 + Code 39 SVG Fallback)
- **Database:** MySQL (`oncospr`, `utf8mb4_unicode_ci`) ผ่าน MAMP Socket (`/Applications/MAMP/tmp/mysql/mysql.sock`, Port `8889`)

### 2.2 สิทธิ์การใช้งานตามบทบาท (Role-Based Access Control)

| Role | หน้าหลัก (`/home`) | ระบบแพทย์ (`/doctor`) | ระบบเภสัชกร (`/pharmacist`) | ระบบพยาบาล (`/nurse`) | Profile ผู้ป่วย (`/reports/patients`) | รายงานสถิติ/KPI (`/reports/analytics`) | จัดการ `medcyto` & `regimens` | จัดการผู้ใช้ (`/users`) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **`superadmin`** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **`admin`** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| **`doctor`** | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ |
| **`pharmacist`** | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ |
| **`nurse`** | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |

---

## 3. โครงสร้างฐานข้อมูล (Database Schema — `oncospr`)

### 3.1 แผนภาพความสัมพันธ์ข้อมูล (ER Diagram)

```mermaid
erDiagram
    onc_users ||--o{ order_h : "creates/confirms"
    wardtbls ||--o{ order_h : "assigned to"
    reg_h ||--|{ reg_d : "contains chemo items"
    reg_h ||--o{ regimen_supportive_meds : "maps defaults"
    medcyto ||--o{ reg_d : "referenced by"
    medcyto ||--o{ order_d : "ordered in"
    medcyto ||--o{ onc_dayrecord : "scheduled in"
    supportive_meds ||--o{ regimen_supportive_meds : "mapped in"
    order_h ||--|{ order_d : "has chemo lines"
    order_h ||--o{ onc_dayrecord : "expanded daily"
    order_h ||--o{ order_supportive_meds : "has pre-med/hydration"
```

### 3.2 รายละเอียดตารางฐานข้อมูลทั้งหมด (19 ตาราง)

#### กลุ่มที่ 1: ตารางคำสั่งใช้ยา การจัดส่ง และการบริหารยารายวัน (Transaction Tables — 5 ตาราง)
1. **`order_h` (Order Header — หัวใบคำสั่งใช้ยา)**
   - **PK:** `or_id` (`varchar(20)`)
   - **คอลัมน์สำคัญ:** `or_guid`, `or_hn`, `or_patname`, `or_age`, `or_sex`, `or_wt`, `or_ht`, `or_bsa`, `or_scr`, `or_gfr`, `or_reg_code` (`varchar(80)`), `or_cycle`, `or_date`, `or_created_at`, `or_ward`, `or_confirm` (0=รอรับ, 1=รับแล้ว), `or_cancel` / `or_cancel_reason` / `or_cancelled_by` / `or_cancelled_at` (Soft Cancel), `or_adjust_percent`, `or_adjust_reason`, `or_doctor_id`, `or_doctor_name`, `or_pharmacist_id`, `or_pharmacist_name`, `or_confirmed_at`
2. **`order_d` (Order Detail — รายการยาเคมีบำบัดในคำสั่ง)**
   - **FK:** `or_id` → `order_h.or_id`, `or_medcode` → `medcyto.dg_code`
   - **คอลัมน์สำคัญ:** `or_orderno`, `or_bag_group` (`BAG-A`–`BAG-D`), `or_medcode`, `or_std_dose`, `or_reduce_pct`, `or_meddose`, `or_medunit`, `or_soln`, `or_solvol`, `or_additives` (JSON สารผสมในขวด), `or_medroute`, `or_medtime`, `or_start`, `or_stop`, `or_duration`, `or_working`, `or_totalvol`, `or_text`, `or_cf`, `or_discont`
3. **`onc_dayrecord` (Daily Administration Schedule — ตารางแตกคำสั่งรายวัน)**
   - แตกจาก `order_d` ตามช่วงวันที่ `or_start` ถึง `or_stop` เมื่อเภสัชกรกด Confirm
   - **คอลัมน์สำคัญ:** `or_id`, `or_daterec`, `or_orderno`, `or_bag_group`, `or_medcode`, `or_meddose`, `or_additives`, `or_working`, `or_totalvol`, `or_text` (เช่น `Day 1/2`), `or_check`, `or_prep` (`or_prepared_at`), `or_dispatch` (`or_dispatch_batch`, `or_dispatched_at`, `or_dispatched_by`), `or_send` (`or_administered_at`, `or_admin_end_at`, `or_administered_by`, `or_admin_note`), `or_discont`
4. **`order_supportive_meds` (ยาสนับสนุนที่แพทย์สั่งจริงในแต่ละใบสั่งยา)**
   - **FK:** `or_id` → `order_h.or_id`
   - **คอลัมน์สำคัญ:** `sm_code`, `sm_name`, `category` (`pre_med_antiemetic`, `pre_med_hypersensitivity`, `pre_hydration`, `post_medication`, `post_hydration`, `home_med`), `dose`, `route`, `instruction`, `sort_order`
5. **`dispatch_batches` (หัวใบนำส่งยาเคมีบำบัดแต่ละรอบ — Batch Delivery Slip)**
   - **PK:** `id`, **Unique:** `batch_no` (`DISP-yymmdd-xxx`)
   - **คอลัมน์สำคัญ:** `dispatch_date`, `patients_count`, `bags_count`, `dispatched_by`, `runner_name`, `note`, `dispatched_at`

#### กลุ่มที่ 2: ตารางสูตรยาและข้อมูลหลัก (Master Tables — 14 ตาราง)
6. **`medcyto` (บัญชียาเคมีบำบัดและยามุ่งเป้า — 78 รหัสตามบัญชีจริง รพ.สวรรค์ประชารักษ์, PK: `dg_code` `varchar(20)`)**
   - แยกเฉพาะยาที่ต้องเบิกจ่ายตามสิทธิการรักษาจริง 8 กลุ่ม (**Trastuzumab, Rituximab, Bevacizumab, Docetaxel, Pemetrexed, Bortezomib, Daratumumab, Infliximab**): `CSMBS/ED` (`62`), `UCS` (`7`: `HZMUC`, `OGVUC`, `RTXMUC`, `ABMU`, `DCTX`, `BTZFREE`, `IFXMUC`), `SSS` (`3`: `HZMSSO`, `OGVSSO`, `RTXMSSO`), `SELF ฿฿` (`6`: `HZMBB`, `OGRB`, `RTXMB`, `DCTXNED`, `PMTB`, `DRTMI`) ส่วนยาเคมีบำบัดพื้นฐาน (ED) ใช้รหัสปกติได้ทุกสิทธิโดยไม่แจ้งเตือนซ้ำซ้อน
7. **`insurance_funds` & `patient_rights` (ตารางกองทุนหลัก 4 กลุ่มและสิทธิการรักษาผู้ป่วย รองรับ `hosxp_pttype`)**
   - เชื่อม `patient_rights.fund_code` → `insurance_funds.fund_code` พร้อมรหัส `hosxp_pttype` เพื่อรองรับการเชื่อมต่อ HOSxP ในอนาคต
8. **`chemo_additives` (บัญชีสารผสมเพิ่มเติมในขวดยาเคมีบำบัด — 8 สารมาตรฐาน + พิมพ์เองได้)**
   - คอลัมน์: `ad_code`, `ad_name`, `default_dose`, `default_unit`, `default_vol_ml`, `sort_order`, `is_active`
8. **`reg_h` (Regimen Header — 83 สูตร รวม 76 SPR Standing Orders OPD/IPD, PK: `rh_id`)** — `rh_code` (`varchar(80)`), `rh_setting` (`OPD`/`IPD`), `rh_used`, `rh_created`
9. **`reg_d` (Regimen Detail)** — `rd_id` → `reg_h.rh_id`, `rd_orderno`, `rd_bag_group`, `rd_medcode`, `rd_meddose`, `rd_medunit`, `rd_sol`, `rd_solvol`, `rd_additives`, `rd_medroute`, `rd_medtime`, `rd_start`, `rd_duration`
10. **`supportive_meds` (บัญชียาสนับสนุน — 45 รายการ, PK: `id`, Unique: `sm_code`)**
    - ครอบคลุมครบ 6 หมวด: Pre-med (Antiemetics + Anti-HSR รวม `Famotidine 40 mg PO` และ `Olanzapine`), Pre-hydration, Post-medication (`MESNA`, `Leucovorin Rescue`), Post-hydration, และ Home-medication
11. **`regimen_supportive_meds` (ตารางผูกค่าเริ่มต้นยาสนับสนุนกับ Regimen — 1,005 รายการ)**
    - เชื่อม `rh_id` ↔ `sm_code` พร้อม `override_dose`, `override_route`, `override_instruction`, `is_default`
12. **`onc_users` (ผู้ใช้งานระบบ)** — `username`, `name`, `email`, `role`, `license_no`, `department`, `is_active`, `password`
13. **ตารางอ้างอิงพื้นฐาน (5 ตาราง):** `units` (รวม `mg/kg`, `Units`), `solutions` (รวม `D5N2`), `routes` (รวม `PO`), `timing`, `wardtbls`

---

## 4. โครงสร้างไฟล์โค้ดหลักของระบบ (Codebase Map)

| ชั้นงาน | ไฟล์หลัก | หน้าที่ความรับผิดชอบ |
| :--- | :--- | :--- |
| **Routes** | `routes/web.php` | กำหนดเส้นทางและ Role Middleware ทั้ง 7 กลุ่ม (รวม `reports.*` และ `pharmacist.dispatch.*`) |
| **Controllers** | `DoctorController.php` | สั่งใช้ยา (BSA/GFR/mg/kg/ถุงรวม/สารผสม), เช็ค Cycle จาก HN, พิมพ์ใบสั่งยา A4, ยกเลิกคำสั่ง |
| | `PharmacistController.php` | รับคำสั่ง, กรองเลือก/ซ่อนหอผู้ป่วย, แก้ไขยาเคมีบำบัด, พิมพ์ใบสั่งยา A4 / ใบจัดยา A5 (เปลี่ยนเป็นเตรียมเสร็จอัตโนมัติ) / สติกเกอร์ 9×7 cm, ศูนย์จัดส่งยา & ใบนำส่ง A4, ยกเลิกคำสั่ง |
| | `NurseController.php` | แสดงรายการให้ยาตรงวันแบบย่อการ์ด, ล็อกปุ่มยืนยันจนกว่าห้องยาจะส่งยาแล้ว, บันทึกเวลาเริ่ม–สิ้นสุดจริง |
| | `PatientReportController.php` | หน้า Patient Chemotherapy Profile (Cumulative Dose Tracker) และรายงานประวัติการรักษาต่อครั้ง & สรุปเวลา TAT (A4) |
| | `AnalyticsReportController.php` | ศูนย์รายงานสถิติและ KPI 7 หมวด (การใช้ยา, อันดับ Regimen, สารน้ำ/ยาเสริม, TAT KPI, ภาระงานหอผู้ป่วย, ความปลอดภัย/Intervention, มูลค่าประหยัด Vial Sharing) + ภาพก่อนพิมพ์ A4 + Export CSV |
| | `MedcytoController.php` / `RegimenController.php` / `AuthController.php` | จัดการข้อมูลหลัก `medcyto`, สูตร Regimen (5 แท็บ + Searchable Dropdown) และบัญชีผู้ใช้ |
| **Seeders** | `SprStandingOrderSeeder.php` / `DemoOrdersSeeder.php` | นำเข้า SPR Standing Orders 76 สูตร + ยาใหม่ 19 ตัว และชุดข้อมูลจำลองผู้ป่วย |
| **Views** | `resources/views/doctor/{index,create,show,print-order}.blade.php` | ระบบแพทย์ (แถวสีเขียว/เหลือง, ถุงรวม/สารผสม, ใบสั่งยา A4 ข้อความต่อเนื่อง) |
| | `resources/views/pharmacist/{index,show,edit,dispatch,print-dispatch,daily-stickers,print-labels,print-working-formula}.blade.php` | ระบบเภสัชกรครบวงจร (กรองหอผู้ป่วย, แก้ไขคำสั่ง, สติกเกอร์ 9×7 cm, ใบจัดยา A5, ใบนำส่งยา A4) |
| | `resources/views/nurse/index.blade.php` | ระบบพยาบาล (ย่อการ์ดผู้ป่วย, ปุ่มแสดงรายการยา, ล็อกปุ่มรอส่งยา, Modal เวลาเริ่ม–จบ) |
| | `resources/views/reports/{patients-index,patient-profile,visit-report,analytics,analytics-print}.blade.php` | ระบบรายงาน Profile ผู้ป่วย, Cumulative Dose, รายงานประวัติการรักษา & TAT, และศูนย์รายงานสถิติ KPI 7 หมวดพร้อมภาพก่อนพิมพ์ A4 |
| | `resources/views/medcyto.blade.php`, `regimens/index.blade.php`, `admin/users.blade.php` | ระบบจัดการข้อมูลหลักสำหรับ Admin / Superadmin |

---

## 5. ประวัติการพัฒนาและการเปลี่ยนแปลงทุกขั้นตอน (Development Changelog)

| เวอร์ชัน | วันที่ | โมดูล / ส่วนงาน | รายละเอียดการเพิ่มและแก้ไข |
| :---: | :---: | :--- | :--- |
| **v1.0** | 16 พ.ย. 2026 | Core System | วางโครงสร้างฐานข้อมูล `oncospr` (utf8mb4), ระบบ Auth/RBAC (`onc_users`), ระบบแพทย์ (BSA/GFR/Dose Banding/Custom Order), ระบบเภสัชกร (Confirm แตกวัน, ใบจัดยา A5, ฉลากยา), ระบบพยาบาล, และ Regimen Master |
| **v1.1** | 17 พ.ย. 2026 | Nurse Station | ปรับหน้าพยาบาลให้แสดง **เฉพาะยาที่ให้ตรงวัน** (ไม่แสดงของวันถัดไป), จัดกลุ่มการ์ดตาม **HN และชื่อ-นามสกุลผู้ป่วย** พร้อมรายการยาย่อยด้านใต้ และปุ่มยืนยันให้ยาครบทุกรายการ |
| **v1.2** | 18 พ.ย. 2026 | Doctor & Pharmacist Index | เพิ่มช่องเลือกวันที่ (Default = ปัจจุบัน) ในหน้า `doctor/index` และ `pharmacist/index` เพื่อแสดงเฉพาะคำสั่งของวันที่เลือก พร้อมปรับ Real-time Polling ตามวันที่ |
| **v1.2.1** | 18 พ.ย. 2026 | Master Data (`medcyto`) | สร้างหน้า `medcyto.blade.php` และ `MedcytoController` สำหรับ CRUD ข้อมูลยาเคมีบำบัด จำกัดสิทธิ์ Admin & Superadmin พร้อมป้องกันการลบยาที่ถูกอ้างอิงแล้ว |
| **v1.3** | 18 พ.ย. 2026 | Stickers & Sequence | 1) กำหนดขนาดสติกเกอร์ทุกดวงเป็น **กว้าง 9 cm × สูง 7 cm**<br>2) เพิ่มคอลัมน์ `reg_d.rd_orderno` และระบบ **ลำดับการให้ยาอัตโนมัติ (แก้ไขได้ + ปุ่ม ▲/▼)** ในสูตร Regimen และช่องกรอกลำดับในหน้าเภสัชกรกรณีไม่มี Regimen<br>3) แสดงลำดับการให้ยาบนสติกเกอร์รูปแบบ **`1/3, 2/3, 3/3`**<br>4) สร้าง **Barcode (`or_id`)** (CODE 128 + Code 39 SVG Fallback) ด้านล่างสติกเกอร์สรุปรายการยา |
| **v1.3.1** | 18 พ.ย. 2026 | Doctor Cycle Auto-Check & Home | 1) เพิ่ม Endpoint `/doctor/patient-history` ตรวจสอบประวัติผู้ป่วยจาก `HN` และเติมค่า **Cycle ถัดไปอัตโนมัติ** (แพทย์แก้ไขได้)<br>2) ปรับการ์ดหน้าหลัก `home.blade.php` แสดงยอด **เฉพาะวันปัจจุบัน** เป็นตัวเลขหลัก และยอดสะสมเป็นตัวอักษรเล็กด้านล่าง<br>3) บันทึกกฎการรัน `php artisan serve` (MAMP PHP + Socket) ลง `AGENTS.md` |
| **v1.4** | 20 พ.ย. 2026 | Per-Drug Dose Reduction & Pre-medication | 1) เพิ่มปุ่มลัด **ปรับลดขนาดยาเฉพาะแต่ละตัวยา** (`0%` ถึง `-50%`) ใน `doctor/create` โดยคงแผงลดทั้งสูตรไว้ครบถ้วน<br>2) สร้างตาราง `supportive_meds`, `regimen_supportive_meds`, `order_supportive_meds` และพัฒนาระบบ **Pre-medication** (Antiemetics 6 รายการ + Anti-Hypersensitivity 5 รายการ พร้อมปุ่มปรับเพิ่มขนาด `Ondansetron inj.`) ผูกตาม Regimen และแสดงผลครบทั้ง แพทย์ / เภสัชกร / พยาบาล |
| **v1.5** | 20 พ.ย. 2026 | Pre-hydration | เพิ่มระบบ **Pre-hydration** (NSS, 5% D/NSS, KCl, MgSO4, 20% Mannitol, Furosemide) ผูกอัตโนมัติกับสูตร Cisplatin/AC และแสดงลำดับ **Pre-medication → Pre-hydration → Chemotherapy** ครบทั้ง แพทย์ / เภสัชกร / พยาบาล |
| **v1.6** | 20 พ.ย. 2026 | Post-medication (MESNA) | เพิ่มยา `IFOS` (Ifosfamide) ใน `medcyto` และพัฒนาระบบ **Post-medication (MESNA Auto-Calculator)** คำนวณขนาด MESNA อัตโนมัติ `60-120%` ของ Ifosfamide / High-dose Cyclophosphamide แบ่งให้ 3 ครั้งที่ `0, +3, +6` ชม. พร้อมตัวเลือกที่ชั่วโมง 0 (**ผสมลงขวดยาเคมีบำบัดเลย** หรือ **แยกผสม NSS ต่างหาก**) แสดงครบทั้ง แพทย์ / เภสัชกร / พยาบาล |
| **v1.7** | 20 พ.ย. 2026 | Post-hydration | เพิ่มระบบ **Post-hydration** (NSS, 5% D/NSS, KCl, MgSO4, Furosemide, Oral Hydration) ผูกอัตโนมัติกับสูตร Cisplatin/AC และขยายช่องปริมาตรสารน้ำในหน้าแพทย์ พร้อมแสดงผลครบทั้ง แพทย์ / เภสัชกร / พยาบาล |
| **v1.8** | 20 พ.ย. 2026 | Home-medication | เพิ่มระบบ **Home-medication** ครบ 11 รายการ (Dexamethasone, Ondansetron, Aprepitant, Olanzapine, Metoclopramide, Domperidone, **Lorazepam 0.5 mg**, Omeprazole, Loperamide, Paracetamol, Filgrastim) ผูกอัตโนมัติตาม Regimen ครบทั้ง แพทย์ / เภสัชกร / พยาบาล |
| **v1.9** | 21 พ.ย. 2026 | Regimen Management (5-Tab Supportive Care + Searchable Dropdown) | อัปเกรดหน้าจัดการสูตรยา (`regimens/index.blade.php` & `RegimenController`) ให้กำหนด **Pre-med, Pre-hydration, Post-med (MESNA), Post-hydration, และ Home-med** ได้ตั้งแต่ตอนสร้างสูตรยาใหม่ พร้อม Modal แก้ไขชุดยาสนับสนุนของสูตรยาเดิม, **Dropdown ค้นหาสูตรยาที่มี Textbox ในตัว**, และซิงค์อัตโนมัติไปยังหน้าแพทย์ |
| **v1.10** | 21 พ.ย. 2026 | Doctor A4 Full Order Sheet | เพิ่มปุ่ม **พิมพ์ใบสั่งยาเต็มรูปแบบ (ขนาด A4 แนวตั้ง)** ในหน้า `doctor/index` และ `doctor/show` (`doctor/print-order.blade.php`) เรียงลำดับตามการสั่งยา: **Pre-medication → Pre-hydration → Chemotherapy → Post-hydration → Post-medication → Home-medication** พร้อม Barcode `or_id` และช่องลงนามแพทย์/เภสัชกร/พยาบาล |
| **v2.0** | 22 พ.ย. 2026 | Multi-Drug Admixture & Unlimited Additives | 1) สร้างตาราง `chemo_additives` (8 สารผสมมาตรฐาน เช่น `7.5% NaHCO3`, `20% Mannitol`, `KCl`, `MgSO4`, `Hydrocortisone`, `MESNA`, `CaGluconate`, `Heparin` + รองรับพิมพ์ชื่อสารผสมอิสระได้ไม่จำกัด)<br>2) เพิ่มคอลัมน์ `rd_bag_group`/`rd_additives` (`reg_d`) และ `or_bag_group`/`or_additives` (`order_d`, `onc_dayrecord`) + เพิ่มยา `VINC` (Vincristine) และ `ETOP` (Etoposide) ใน `medcyto`<br>3) อัปเกรดฟอร์มแพทย์ (`doctor/create.blade.php`) ให้เลือก **กลุ่มถุงรวม (`BAG-A` ถึง `BAG-D`)** เพื่อผสมยาเคมีบำบัดหลายชนิดลงในขวดเดียวกัน (เช่น DA-EPOCH) พร้อมซิงก์สารน้ำ/ปริมาตร/วิถีทาง/เวลาอัตโนมัติ และปุ่ม **`+ ผสมสารอื่นในขวดนี้`** แบบไม่จำกัดจำนวน<br>4) รวมยาในถุงเดียวกันพิมพ์เป็น **1 สติกเกอร์ขนาด 9×7 cm** (`daily-stickers`, `print-labels`), ผสานเซลล์สารน้ำเป็น **1 ถุงรวมพร้อมแถบเตือน** ใน **ใบจัดยา Working Formula (A5 แนวนอน)** (`print-working-formula`), แสดงแบบข้อความต่อเนื่องในใบสั่งยา A4 (`print-order`) รวมถึงหน้าแพทย์ เภสัชกร และพยาบาลครบวงจร |
| **v2.1** | 22 พ.ย. 2026 | Pharmacist Chemotherapy Order Edit & A4 Print | 1) เพิ่มหน้า **แก้ไขคำสั่งใช้ยาเคมีบำบัดสำหรับเภสัชกร (หลังปรึกษาแพทย์)** (`GET /pharmacist/order/{orId}/edit`, `PUT /pharmacist/order/{orId}`, `pharmacist/edit.blade.php`) รองรับแก้ไขเฉพาะรายการยาเคมีบำบัด (`order_d`: เปลี่ยนยา/เพิ่ม/ลบ, ขนาดยา, % ลดขนาด, ถุงรวม `BAG-A`–`D`, สารน้ำ, สารผสมในขวด, วิถีทาง/เวลา, ช่วงวันที่) พร้อมคำนวณ `Working mL`/`Total Vol` อัตโนมัติ, บันทึก **Intervention Note** การปรึกษาแพทย์ และแตก `onc_dayrecord` ใหม่อัตโนมัติโดยไม่กระทบ Pre-med/Hydration/Post-med/Home-med<br>2) เพิ่มปุ่ม **พิมพ์ใบสั่งยา (A4)** ในหน้าเภสัชกร (`GET /pharmacist/order/{orId}/print/order-sheet`) ใช้รูปแบบมาตรฐานเดียวกันกับใบสั่งยาแพทย์หลังแก้ไขคำสั่งเรียบร้อยแล้ว |
| **v2.2** | 22 พ.ย. 2026 | Order Cancellation & 9×7 cm Sticker Page Size | 1) เพิ่มฟิลด์ `or_cancel`, `or_cancel_reason`, `or_cancelled_by`, `or_cancelled_at` ใน `order_h` และระบบ **ยกเลิกคำสั่งใช้ยา (ไม่ลบข้อมูล)** สำหรับทั้ง **แพทย์** และ **เภสัชกร** พร้อม Modal ระบุเหตุผล, เปลี่ยนสถานะ `or_discont = 1` ใน `order_d`/`onc_dayrecord`, ซ่อนรายการที่ถูกยกเลิกจากหน้าพยาบาลและสติกเกอร์รายวันโดยอัตโนมัติ และเพิ่มตัวกรองสถานะ `ยกเลิกแล้ว` ในหน้ารายการแพทย์และเภสัชกร<br>2) ตั้งค่าหน้ากระดาษพิมพ์สติกเกอร์ (`@page { size: 9cm 7cm; margin: 0; }`) แบบ **1 ดวงต่อ 1 หน้า** สำหรับเครื่องพิมพ์สติกเกอร์ความร้อนใน `daily-stickers.blade.php` และ `print-labels.blade.php` |
| **v2.3** | 22 พ.ย. 2026 | Pharmacy-to-Nurse Handoff Status (4-Stage Pipeline) | เพิ่มฟิลด์ `or_dispatch`, `or_prepared_at`, `or_dispatched_at`, `or_dispatched_by` ใน `onc_dayrecord` แยกสถานะการส่งต่อยาระหว่างเภสัชกรและพยาบาลชัดเจนครบ 4 ขั้นตอน: **กำลังเตรียมยา → เตรียมยาแล้วรอส่ง → กำลังส่งยาไปหอผู้ป่วย (พร้อมเวลาส่ง) → พยาบาลรับ/บริหารยาแล้ว** พร้อมปุ่มกดอัปเดตในหน้าเภสัชกรและการ์ดสถิติ 5 ช่องในหน้าพยาบาล |
| **v2.4** | 22 พ.ย. 2026 | Patient Chemotherapy Profile & Per-Visit TAT Report | 1) เพิ่มฟิลด์ `order_h.or_created_at`, `onc_dayrecord.or_administered_at`, `onc_dayrecord.or_administered_by` เพื่อเก็บเวลาจริงครบทั้ง 5 ขั้นตอน<br>2) สร้าง `PatientReportController` และหน้า **Profile การรับยาของผู้ป่วย** (`/reports/patients`, `/reports/patients/{hn}/profile`) แสดงได้ทั้ง **แพทย์และเภสัชกร** พร้อมตาราง **Cumulative Dose Tracker** (ขนาดยาสะสม mg และ mg/m²) และประวัติทุก Cycle<br>3) สร้าง **รายงานประวัติการรับการรักษาต่อครั้ง** (`/reports/orders/{orId}/visit-report`) แสดงเส้นเวลา 5 ขั้นตอนตั้งแต่แพทย์สั่งจนถึงพยาบาลบริหารยา + **สรุปเวลา Turnaround Time (TAT)** รายช่วงและเวลารวม + พิมพ์ขนาด A4 |
| **v2.5** | 4 ธ.ค. 2026 | Nurse Start/End Infusion Time & A4 Report Print Fix | 1) เพิ่มคอลัมน์ `or_admin_end_at` และ `or_admin_note` ใน `onc_dayrecord` พร้อม Modal **บันทึก/ปรับเวลาเริ่ม–สิ้นสุดการให้ยาจริง** (`nurse/index.blade.php` & `NurseController@acknowledge`) และแสดงเวลาเริ่ม–จบพร้อมชื่อพยาบาลบนหน้าพยาบาลและรายงานการรักษาชัดเจน<br>2) ปรับปรุงการพิมพ์กระดาษ A4 สำหรับทั้งหน้า `visit-report.blade.php` (ใช้ Flex + `print-color-adjust: exact` รองรับ Safari/Chrome 100%) และเพิ่มปุ่ม **พิมพ์ Profile ผู้ป่วย (A4)** พร้อมหัวเอกสารโรงพยาบาลในหน้า `patient-profile.blade.php` |
| **v3.0** | 4 ธ.ค. 2026 | SPR Hospital Standing Orders Import (76 Regimens + 19 Drugs) | 1) สกัดและนำเข้า **Standing Order เคมีบำบัดของ รพ.สวรรค์ประชารักษ์ ครบทั้ง 76 สูตร** (OPD **53 สูตร** + IPD **23 สูตร**) ลง `reg_h`, `reg_d`, `regimen_supportive_meds` ผ่าน `SprStandingOrderSeeder`<br>2) เพิ่มยาเคมีบำบัดและยามุ่งเป้าใหม่ **19 ชนิด** ลง `medcyto` (รวมทั้งหมด 34 รายการ) + ขยาย `rh_code`/`or_reg_code` เป็น `varchar(80)` + เพิ่ม `reg_h.rh_setting` (`OPD`/`IPD`)<br>3) ปรับปรุง `supportive_meds` ตามบัญชียาปัจจุบัน (ไม่เพิ่ม Ramosetron/Granisetron/Prochlorperazine, แทนที่ Ranitidine 50 mg ด้วย **Famotidine 40 mg tab PO**, ผูก **Olanzapine tab** ทั้ง Pre-med & Home-med, เพิ่ม Benadryl, Vit B12, NSS 500 mL, NaHCO3, LV Rescue, FeSO4, Folic, Senokot, Tramadol, Prednisolone)<br>4) เพิ่มหน่วย **`mg/kg`** (`× น้ำหนักตัว`) และ **`Units`** ในระบบคำนวณขนาดยาของแพทย์ (`doctor/create.blade.php`)<br>5) ปรับสีแถวคำสั่งในหน้าแพทย์และเภสัชกรให้สอดคล้องกัน: **รับคำสั่งแล้ว = สีเขียวอ่อน (`#dcfce7`)**, **รอเภสัชกรรับคำสั่ง = สีเหลืองอ่อน (`#fef9c3`)**, **ยกเลิกแล้ว = สีเทาจาง** พร้อมตัวกรองเลือก/ซ่อนหอผู้ป่วย (`ward` / `exclude_wards[]`) และตั้งค่า `Paginator::useBootstrapFive()` |
| **v3.1** | 4 ธ.ค. 2026 | Batch Dispatch & Delivery Slip System | 1) สร้างตาราง `dispatch_batches` และเพิ่มคอลัมน์ `onc_dayrecord.or_dispatch_batch` (Model `DispatchBatch`)<br>2) สร้างหน้า **ศูนย์จัดส่งยาและออกใบนำส่ง (`/pharmacist/dispatch`)** แสดง **เฉพาะเคสที่เตรียมยาแล้วรอส่ง (`or_prep = 1`)** โดยเมื่อเภสัชกรคลิก **พิมพ์ใบจัดยา (`workingFormula`)** ระบบจะเปลี่ยนสถานะจากรอผสมเป็น **`เตรียมยาแล้วรอส่ง`** อัตโนมัติ และเมื่อกดออกใบนำส่ง (`DISP-yymmdd-xxx`) จะเปลี่ยนสถานะเป็น **`ส่งยาให้หอผู้ป่วยแล้ว`** พร้อมตัดออกจากคิวไม่ปนในรอบใหม่<br>3) สร้างแบบฟอร์ม **พิมพ์ใบนำส่งยาเคมีบำบัด (A4)** (`/pharmacist/dispatch/{batchNo}/print`) พร้อม Barcode, ตารางผู้ป่วยเรียงตามหอผู้ป่วย, ช่องตรวจรับ และช่องลายเซ็นพยาบาลผู้รับยา + ประวัติใบนำส่งสำหรับพิมพ์ซ้ำได้<br>4) ปรับหน้าพยาบาล (`nurse/index.blade.php` & `NurseController`) ให้แสดงเฉพาะข้อมูลผู้ป่วยและหอผู้ป่วยเป็นค่าเริ่มต้น พร้อมปุ่ม **`แสดงรายการยา`** (Collapse) และ **ล็อกปุ่มยืนยันการให้ยา** หากเภสัชกรยังไม่ได้กดส่งยารายการนั้นมายังหอผู้ป่วย (`or_dispatch = 1` ทั้งฝั่ง UI และ Backend) |
| **v3.2** | 4 ธ.ค. 2026 | Executive Analytics & KPI Reporting Center | สร้าง `AnalyticsReportController` และหน้า **`/reports/analytics`** (จำกัดสิทธิ์ `superadmin` และ `admin` ในเบื้องต้น) ครบ 6 หมวดรายงาน: 1) การใช้ยาเคมีบำบัดแต่ละชนิด + ประมาณการขวด/มูลค่า 2) อันดับสูตรยา Regimen 3) ปริมาณการใช้สารน้ำ สารผสม และยาสนับสนุน 4) ตัวชี้วัดระยะเวลารอคอย (TAT KPI แยก All/OPD/IPD) 5) ภาระงานรายหอผู้ป่วยและรอบใบนำส่ง 6) ความปลอดภัยด้านยา การลดขนาดยา การแทรกแซง และ Cost-Avoidance พร้อมหน้า **ภาพก่อนพิมพ์ขนาด A4 แยกทุกรายงาน (`/reports/analytics/print/{section}`)** (มีหัวกระดาษโรงพยาบาล, สลับดูครบทุกหมวด, ช่องลงนาม) และ **ส่งออก Excel (CSV ภาษาไทย)** |
| **v3.3** | 4 ธ.ค. 2026 | Centralized Vial Sharing & Cost Savings Report | เพิ่มรายงานหมวดที่ 7 **มูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Same-Day Vial Sharing)** ในหน้า `/reports/analytics` คำนวณเปรียบเทียบ **จำนวนขวด/ปริมาณยาเหลือทิ้ง (`mg`) หากจ่ายแยกแต่ละราย vs แชร์ขวดรวมในวันเดียวกัน** จาก `dg_conc × dg_vol` และราคาทุน `dg_price` พร้อมยอดประหยัดจริง (ขวด, `mg`, `%`, บาท), แจ้งเตือนยากรณียังไม่ระบุราคาทุน, หน้า **ภาพก่อนพิมพ์ A4 (`/reports/analytics/print/savings`)** และส่งออก Excel CSV (`section=savings`) |
| **v3.4** | 5 ธ.ค. 2026 | Responsive Left Sidebar & UX Enhancements | 1) ปรับโครงสร้างเมนูหลัก (`layouts/app.blade.php`) จากแถบด้านบนมาเป็น **Left Sidebar แบ่งหมวดหมู่ชัดเจน** (ภาพรวมระบบ, งานคลินิก & ปฏิบัติการ, รายงาน & วิเคราะห์, จัดการข้อมูลหลัก) รองรับ **ปุ่มย่อ/ขยายเมนูบน Desktop** (จำค่าไว้ใน `localStorage`) และ **ย่อเป็นปุ่มแฮมเบอร์เกอร์ (`☰` Offcanvas Drawer) อัตโนมัติ** เมื่อใช้งานบนมือถือ/แท็บเล็ต (`< 992px`) พร้อมซ่อนอัตโนมัติในโหมดสั่งพิมพ์ A4<br>2) ปรับหน้า **Profile ผู้ป่วย (`/reports/patients`)** ไม่ดึงรายชื่อผู้ป่วยทั้งหมดขึ้นมาแสดงตอนเปิดหน้าแรก ให้รอผู้ใช้พิมพ์ค้นหาแล้วจึงคิวรีข้อมูลมาแสดง<br>3) เพิ่มปุ่ม **เปิดรายงานทั้งหมด (7 หมวด)** และปุ่ม **ภาพก่อนพิมพ์ทั้งหมด (A4)** แบบคลิกเดียวในหน้า `/reports/analytics` เพื่อแสดงและสั่งพิมพ์รายงานครบทั้ง 7 หมวดในคราวเดียว (พร้อมคงแท็บและปุ่มภาพก่อนพิมพ์แยกทีละหมวดไว้ครบ) |
| **v4.0** | 5 ธ.ค. 2026 | Patient Insurance Rights & Real SPR 4-Fund Formulary (HOSxP-Ready) | 1) **Full Backup ก่อนอัปเกรด** (`backups/pre_v4_20261205/`) + เพิ่ม AI Agent ใหม่ `reimbursement-auditor`<br>2) สร้างตาราง **`insurance_funds`** (4 กองทุน: `CSMBS`/`UCS`/`SSS`/`SELF`) และ **`patient_rights`** (รองรับ `hosxp_pttype`) + ขยาย `dg_code`/`or_medcode`/`rd_medcode` เป็น `varchar(20)`<br>3) นำเข้าบัญชียาจริง รพ.สวรรค์ประชารักษ์ (`SprRealMedcytoFundSeeder` รวม **78 รายการ**) โดยแยกเฉพาะ **8 กลุ่มยาที่ต้องเบิกตามสิทธิจริง** (Trastuzumab, Rituximab, Bevacizumab, Docetaxel, Pemetrexed, Bortezomib, Daratumumab, Infliximab เช่น `HZMOCPA`/`HZMUC`/`OGVUC`/`HZMSSO`/`HZMBB`, `RTXMUC`/`RTXMSSO`/`RTXMB`, `ABMU`, `DCTX`, `PMTB`) ส่วนยา ED พื้นฐานใช้รหัสปกติได้ทุกสิทธิไม่แจ้งเตือนซ้ำซ้อน<br>4) **หน้าแพทย์ (`doctor/create`):** เพิ่มช่องเลือก **สิทธิการรักษาผู้ป่วย** โดยแพทย์ยังสั่งจาก 76 Regimens ได้สะดวกเหมือนเดิมไม่ต้องเปลี่ยนรหัสยาเอง<br>5) **หน้าเภสัชกร (`pharmacist/show` & `index`):** แสดงป้ายกองทุน, ปุ่ม **ปรับรหัสยาทั้งใบตามสิทธิ (1 คลิก)**, ปุ่มสลับรหัสจริงเฉพาะตัว (เฉพาะยาที่มีรหัสแยกกองทุน) และชื่อยาคลินิกแบบสะอาดบนสติกเกอร์ (9×7 cm)<br>6) **รายงานสถิติ (`/reports/analytics` & ภาพก่อนพิมพ์ A4):** เพิ่มตัวกรอง **กองทุน** ครบทุกหมวดรายงานและ Vial Sharing |
| **v4.1** | 5 ธ.ค. 2026 | Full Pharmacist Order Editing & Inline NED Code Switch | 1) เพิ่มปุ่ม **`เปลี่ยนรหัสยา / NED`** แบบ Inline บนหน้า `pharmacist/show` ให้เภสัชกรเปลี่ยนรหัสยาใดก็ได้จากทั้ง 78 รหัสใน `medcyto` (เช่น NED) พร้อมคำนวณ `Working mL` และ `Total Vol` ใหม่ให้อัตโนมัติ<br>2) อัปเกรดหน้า **`แก้ไขคำสั่งยาสำหรับเภสัชกร (/pharmacist/order/{orId}/edit)`** ให้แก้ไขได้ครบ **ทุกส่วนของใบสั่งยา** หลัง Consult แพทย์ทางโทรศัพท์: ข้อมูลผู้ป่วย/หอผู้ป่วย/สิทธิการรักษา/วันเริ่ม/Cycle/น้ำหนัก-ส่วนสูง-SCr (คำนวณ BSA/GFR อัตโนมัติ), รายการยาเคมีบำบัด (`order_d`), และ **ยาสนับสนุน/สารน้ำร่วมรักษาครบ 5 กลุ่ม (`order_supportive_meds`)** พร้อมบันทึก Intervention Note และแตก `onc_dayrecord` ใหม่ได้ทันที |
| **v4.2** | 5–6 ธ.ค. 2026 | Real-Time Clinical Decision Support (CDS — Hard Stop Popup & Stability) | 1) เพิ่มคอลัมน์เกณฑ์ความเข้ากันได้และความคงตัวใน `medcyto` (`dg_forbidden_sol`, `dg_rec_sol`, `dg_min_conc`, `dg_max_conc`, `dg_stability_note`) ครอบคลุม 15 กลุ่มยาหลัก (33 รหัส เช่น `Oxaliplatin` ห้าม `NSS/D5S/D5N2`, `Trastuzumab`/`Bevacizumab`/`Pemetrexed` ห้าม `D5W`, `Cisplatin` ห้าม `D5W`, `Etoposide ≤ 0.40 mg/mL`, `Paclitaxel 0.3–1.2`, `Docetaxel 0.3–0.74`, `Carboplatin ≥ 0.50`, `Rituximab 1–4 mg/mL`)<br>2) สร้าง `ClinicalStabilityService` ตรวจแบบ **Hard Stop ทั้ง Frontend + Backend** ครบทั้ง 2 กรณี (สารน้ำห้ามใช้ร่วมกัน และความเข้มข้นเกิน/ต่ำกว่าเกณฑ์คงตัว) พร้อม **Popup แจ้งเตือนตรงกลางหน้าจอ** และปุ่ม **1-Click Auto-Fix** (`ปรับเป็น D5W/NSS ทันที` / `ปรับสารน้ำเป็น 250/500 mL` / `ปรับแก้ทั้งหมดอัตโนมัติ`) ในทั้งหน้าแพทย์ (`doctor/create`) และหน้าเภสัชกร (`pharmacist/edit` & `pharmacist/show`) |

### 5.1 สรุปเวอร์ชันหลัก & โครงสร้าง GitHub Release Branches (`https://github.com/P1QK/oncocpoe`)

| เวอร์ชันหลัก | Branch บน GitHub | Git Tag | สรุปความสามารถหลักของรุ่น |
| :--- | :--- | :---: | :--- |
| **รุ่นที่ 1 (`v1.0 – v1.10`)** | *(อยู่ในประวัติ `main`)* | - | รากฐานระบบ `oncospr`, RBAC 5 สิทธิ์, BSA/GFR/Dose Banding, Supportive Care ครบ 5 กลุ่ม (Pre-med, Pre-hyd, Post-med MESNA, Post-hyd, Home-med), สติกเกอร์ 9×7 cm + Barcode, ใบสั่งยา A4 |
| **รุ่นที่ 2 (`v2.0 – v2.4`)** | **`release/v2`** | **`v2.4`** | Multi-Drug Admixture (`BAG-A`–`D`) + สารผสมในขวดไม่จำกัด, Pharmacist Edit & A4 Print, Soft Cancel, 4-Stage Handoff, Patient Profile + Cumulative Dose Tracker และรายงาน TAT ต่อครั้ง |
| **รุ่นที่ 3 (`v3.0 – v3.4`)** | **`release/v3`** | **`v3.4`** | นำเข้า 76 SPR Hospital Standing Orders (53 OPD + 23 IPD), Batch Dispatch & ใบนำส่ง A4, Nurse Safety Lock, Executive Analytics 7 หมวด + Vial Sharing & Cost Savings, ภาพก่อนพิมพ์ A4 แยก/รวม, Responsive Left Sidebar + Mobile Hamburger |
| **รุ่นที่ 4 (`v4.0 – v4.2`)** | **`main`** & **`release/v4`** | **`v4.2`** | สิทธิการรักษาผู้ป่วย & บัญชียาจริง 4 กองทุน (78 รหัส แยก 8 กลุ่มยาตามสิทธิ, HOSxP-Ready), เภสัชกรแก้ไขคำสั่งยาได้ครบทุกส่วน + เปลี่ยนรหัสยา/NED แบบ Inline, และ Real-Time CDS Hard Stop Popup + 1-Click Auto-Fix |

---

## 6. แผนการพัฒนาระยะถัดไป (Roadmap & Future Phases)

### ความสำเร็จที่ส่งมอบครบถ้วนแล้ว (Completed Milestones — v1.0 ถึง v4.2)
- [x] **Phase 1.6 – 1.8:** ระบบ Supportive Care ครบ 5 กลุ่ม (**Pre-med, Pre-hydration, Post-med MESNA, Post-hydration, Home-med**)
- [x] **Phase 2.0 – 2.5:** Multi-Drug Admixture, Pharmacist Edit & Intervention, Soft Cancel, 4-Stage Handoff, Patient Profile & Cumulative Dose, Nurse Start–End Infusion Time & A4 Print
- [x] **Phase 3.0 – 3.1:** นำเข้า **76 SPR Hospital Standing Orders (53 OPD + 23 IPD)** + 19 ยาใหม่ + ระบบ **Batch Dispatch & Delivery Slip (A4)** + Nurse Safety Lock
- [x] **Phase 3.2 – 3.4:** **Executive Analytics & KPI Reporting Center ครบ 7 หมวด** (รวม **Same-Day Vial Sharing & Cost Savings**), ปุ่ม **เปิดรายงานทั้งหมด (7 หมวด)** & **ภาพก่อนพิมพ์ทั้งหมด (A4)**, **Responsive Left Sidebar + Mobile Hamburger**, และ **On-Demand Patient Profile Search**
- [x] **Phase 4.0 – 4.2:** **Patient Insurance Rights & Real SPR 4-Fund Formulary (78 รหัส)**, **Full Pharmacist Order Editing & Inline NED Switch**, **Real-Time CDS Hard Stop Popup & Stability Guard**, และจัดเก็บครบทุกเวอร์ชันบน GitHub (`release/v2`, `release/v3`, `release/v4` + Tags)

### แผนพัฒนาระยะถัดไป (Upcoming Roadmap)
- [ ] **Master Data Pricing & HOSxP `icode`:** กรอกราคาทุนต่อขวด (`dg_price`) และรหัส `dg_hosxp_icode` สำหรับยาเฉพาะทางในหน้า `/medcyto` เพื่อให้รายงานมูลค่าประหยัด (บาท) และยอดเบิกจ่ายครบ 100%
- [ ] **Analytics RBAC Expansion:** ขยายสิทธิ์การเข้าถึงศูนย์รายงานสถิติ `/reports/analytics` ให้หัวหน้ากลุ่มงาน/เภสัชกร/แพทย์ผู้บริหารตามนโยบายโรงพยาบาล
- [ ] **Phase 5.0 (เมื่อได้รับอนุมัติ):** เชื่อมต่อระบบโรงพยาบาล **HOSxP** (ดึงชื่อผู้ป่วย, สิทธิการรักษา `pttype`, น้ำหนัก/ส่วนสูง, ผล Lab `SCr`/`CBC`, และประวัติแพ้ยาแบบ Read-Only อัตโนมัติ)
