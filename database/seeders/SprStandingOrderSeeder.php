<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SprStandingOrderSeeder extends Seeder
{
    public function run(): void
    {
        // 1. เพิ่มยาเคมีบำบัด/ยามุ่งเป้าใหม่ 19 ชนิดลงตาราง medcyto (ไม่ทับของเดิมที่มีอยู่แล้ว)
        $newMeds = [
            ['dg_code' => 'DOCE',  'dg_name' => 'Docetaxel (Taxotere)',          'dg_fullname' => 'Docetaxel 20 mg/mL concentrate',          'dg_conc' => 20.00,  'dg_vol' => 4.00,  'dg_precaution' => 'High-Alert / Hypersensitivity risk — ต้องให้ Pre-med Dexamethasone + Diphenhydramine + Famotidine'],
            ['dg_code' => 'MTX',   'dg_name' => 'Methotrexate (MTX)',            'dg_fullname' => 'Methotrexate 25 mg/mL injection',         'dg_conc' => 25.00,  'dg_vol' => 2.00,  'dg_precaution' => 'High-Alert — กรณี High-Dose ต้องทำ Urine Alkalinization (NaHCO3) และให้ Leucovorin Rescue'],
            ['dg_code' => 'CAPE',  'dg_name' => 'Capecitabine (Xeloda)',         'dg_fullname' => 'Capecitabine 500 mg film-coated tablet',  'dg_conc' => 500.00, 'dg_vol' => 1.00,  'dg_precaution' => 'Oral Chemotherapy — รับประทานหลังอาหารภายใน 30 นาที เฝ้าระวัง Hand-Foot Syndrome และท้องเสีย'],
            ['dg_code' => 'VNB',   'dg_name' => 'Vinorelbine (Navelbine)',       'dg_fullname' => 'Vinorelbine 10 mg/mL injection',          'dg_conc' => 10.00,  'dg_vol' => 5.00,  'dg_precaution' => 'Vesicant — ห้ามให้ทาง Intrathecal (Fatal!) หยดเร็วภายใน 6-10 นาทีแล้ว Flush NSS ทันที'],
            ['dg_code' => 'EPI',   'dg_name' => 'Epirubicin (Pharmorubicin)',    'dg_fullname' => 'Epirubicin HCl 2 mg/mL injection',        'dg_conc' => 2.00,   'dg_vol' => 25.00, 'dg_precaution' => 'Vesicant / Cardiotoxicity — ระวัง Extravasation และติดตามขนาดยาสะสม (Max 900 mg/m2)'],
            ['dg_code' => 'TRAST', 'dg_name' => 'Trastuzumab (Herceptin)',       'dg_fullname' => 'Trastuzumab 21 mg/mL (440 mg/vial)',      'dg_conc' => 21.00,  'dg_vol' => 20.00, 'dg_precaution' => 'Monoclonal Ab — ห้ามผสมใน D5W (ต้องใช้ NSS เท่านั้น) เฝ้าระวัง Infusion Reaction & LVEF'],
            ['dg_code' => 'BLEO',  'dg_name' => 'Bleomycin',                     'dg_fullname' => 'Bleomycin 15 units/vial injection',       'dg_conc' => 15.00,  'dg_vol' => 1.00,  'dg_precaution' => 'Pulmonary toxicity — ติดตามขนาดยาสะสม (Max 400 units) และเฝ้าระวังไข้/หนาวสั่น'],
            ['dg_code' => 'IXAB',  'dg_name' => 'Ixabepilone (Ixempra)',         'dg_fullname' => 'Ixabepilone 2 mg/mL (45 mg/vial)',        'dg_conc' => 2.00,   'dg_vol' => 22.50, 'dg_precaution' => 'Hypersensitivity risk (Cremophor) — ต้องให้ Pre-med H1+H2 blocker และใช้ชุดให้ยา Non-DEHP'],
            ['dg_code' => 'PEME',  'dg_name' => 'Pemetrexed (Alimta)',           'dg_fullname' => 'Pemetrexed 25 mg/mL (500 mg/vial)',       'dg_conc' => 25.00,  'dg_vol' => 20.00, 'dg_precaution' => 'ต้องได้รับ Folic acid + Vitamin B12 1,000 mcg IM และ Dexamethasone เพื่อลดพิษต่อไขกระดูก/ผื่น'],
            ['dg_code' => 'MMC',   'dg_name' => 'Mitomycin-C (MMC)',             'dg_fullname' => 'Mitomycin-C 0.5 mg/mL (10 mg/vial)',      'dg_conc' => 0.50,   'dg_vol' => 20.00, 'dg_precaution' => 'Vesicant — ระวัง Extravasation อย่างเคร่งครัด และเฝ้าระวัง Hemolytic Uremic Syndrome'],
            ['dg_code' => 'BEVA',  'dg_name' => 'Bevacizumab (Avastin)',         'dg_fullname' => 'Bevacizumab 25 mg/mL (100/400 mg)',       'dg_conc' => 25.00,  'dg_vol' => 4.00,  'dg_precaution' => 'Monoclonal Ab — ห้ามผสมใน D5W (ใช้ NSS เท่านั้น) ห้าม IV Push เฝ้าระวัง HTN/Proteinuria'],
            ['dg_code' => 'BCNU',  'dg_name' => 'Carmustine (BCNU)',             'dg_fullname' => 'Carmustine 3.3 mg/mL (100 mg/vial)',      'dg_conc' => 3.30,   'dg_vol' => 30.00, 'dg_precaution' => 'Irritant / Light sensitive — หยดช้าๆ 1-2 ชม. เพื่อลดอาการปวดแสบหลอดเลือดและหน้าแดง'],
            ['dg_code' => 'CETUX', 'dg_name' => 'Cetuximab (Erbitux)',           'dg_fullname' => 'Cetuximab 5 mg/mL (100 mg/20 mL)',        'dg_conc' => 5.00,   'dg_vol' => 20.00, 'dg_precaution' => 'Monoclonal Ab — ต้องให้ Pre-med H1 blocker เฝ้าระวัง Infusion Reaction และ Hypomagnesemia'],
            ['dg_code' => 'DTIC',  'dg_name' => 'Dacarbazine (DTIC)',            'dg_fullname' => 'Dacarbazine 10 mg/mL (200 mg/vial)',      'dg_conc' => 10.00,  'dg_vol' => 20.00, 'dg_precaution' => 'Light sensitive / Highly emetogenic — ป้องกันแสงระหว่างหยดยาและให้ Antiemetics ครบชุด'],
            ['dg_code' => 'LDOXO', 'dg_name' => 'Liposomal Doxorubicin (Caelyx)','dg_fullname' => 'Pegylated Liposomal Doxorubicin 2 mg/mL', 'dg_conc' => 2.00,   'dg_vol' => 10.00, 'dg_precaution' => 'ห้ามผสมใน NSS (ต้องใช้ D5W เท่านั้น!) เฝ้าระวัง Infusion Reaction และ Hand-Foot Syndrome'],
            ['dg_code' => 'MITOX', 'dg_name' => 'Mitoxantrone',                  'dg_fullname' => 'Mitoxantrone 2 mg/mL (20 mg/10 mL)',      'dg_conc' => 2.00,   'dg_vol' => 10.00, 'dg_precaution' => 'Cardiotoxicity — ปัสสาวะอาจมีสีน้ำเงิน-เขียว 24-48 ชม. ระวัง Extravasation'],
            ['dg_code' => 'VBL',   'dg_name' => 'Vinblastine',                   'dg_fullname' => 'Vinblastine 1 mg/mL (10 mg/vial)',        'dg_conc' => 1.00,   'dg_vol' => 10.00, 'dg_precaution' => 'Vesicant — ห้ามให้ทาง Intrathecal (Fatal!) ระวัง Extravasation อย่างเคร่งครัด'],
            ['dg_code' => 'TOPO',  'dg_name' => 'Topotecan',                     'dg_fullname' => 'Topotecan 1 mg/mL (4 mg/vial)',           'dg_conc' => 1.00,   'dg_vol' => 4.00,  'dg_precaution' => 'High-Alert — เฝ้าระวัง Neutropenia / Thrombocytopenia รุนแรง'],
            ['dg_code' => 'AFLIB', 'dg_name' => 'Aflibercept (Zaltrap)',         'dg_fullname' => 'Aflibercept 25 mg/mL (100 mg/4 mL)',      'dg_conc' => 25.00,  'dg_vol' => 4.00,  'dg_precaution' => 'Anti-VEGF — ใช้ Filter 0.2 micron หยดใน 1 ชม. เฝ้าระวัง HTN, Proteinuria, Bleeding'],
        ];

        foreach ($newMeds as $m) {
            DB::table('medcyto')->updateOrInsert(
                ['dg_code' => $m['dg_code']],
                [
                    'dg_name'       => $m['dg_name'],
                    'dg_fullname'   => $m['dg_fullname'],
                    'dg_conc'       => $m['dg_conc'],
                    'dg_vol'        => $m['dg_vol'],
                    'dg_precaution' => $m['dg_precaution'],
                ]
            );
        }

        // 2. อัปเดตและเพิ่มยาสนับสนุน (supportive_meds) ตามบัญชียาปัจจุบันที่เภสัชกรกำหนด
        //    - ไม่เพิ่ม Ramosetron, Granisetron, Prochlorperazine, Ranitidine
        //    - แทนที่ Ranitidine 50 mg ด้วย Famotidine 40 mg tab PO
        //    - ใช้ Olanzapine tab ในทั้ง Pre-med และ Home-med
        DB::table('supportive_meds')->where('sm_code', 'PM_FAMO')->update([
            'sm_name'             => 'Famotidine 40 mg tab. (แทน Ranitidine)',
            'default_dose'        => '40 mg',
            'dose_options'        => json_encode(['20 mg', '40 mg']),
            'default_route'       => 'PO',
            'default_instruction' => 'รับประทาน 30-60 นาที ก่อนให้ยาเคมีบำบัด (ใช้แทน Ranitidine 50 mg IV)',
            'updated_at'          => now(),
        ]);

        DB::table('supportive_meds')->where('sm_code', 'PM_OLAN')->update([
            'sm_name'             => 'Olanzapine tab.',
            'default_dose'        => '5 mg',
            'dose_options'        => json_encode(['5 mg', '10 mg']),
            'default_route'       => 'PO',
            'default_instruction' => 'รับประทานก่อนให้ยาเคมีบำบัด 30-60 นาที (กลุ่ม HEC/MEC)',
            'updated_at'          => now(),
        ]);

        DB::table('supportive_meds')->where('sm_code', 'HM_OLAN')->update([
            'sm_name'             => 'Olanzapine 5 mg tab.',
            'default_dose'        => '5 mg (1 tab)',
            'dose_options'        => json_encode(['5 mg (1 tab)', '10 mg (2 tabs)']),
            'default_route'       => 'PO',
            'default_instruction' => 'รับประทานก่อนนอน วันละ 1 ครั้ง (Day 2-4) ป้องกันคลื่นไส้-อาเจียนระยะหลัง',
            'updated_at'          => now(),
        ]);

        $extraSupportive = [
            // Pre-medication ใหม่ (เฉพาะที่ผ่านการอนุมัติ)
            [
                'sm_code'             => 'PM_BENA',
                'sm_name'             => 'Diphenhydramine (Benadryl)',
                'category'            => 'pre_med_hypersensitivity',
                'default_dose'        => '25 mg',
                'dose_options'        => json_encode(['25 mg', '50 mg']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทาน 30-60 นาที ก่อนให้ยาเคมีบำบัดกลุ่ม Taxanes / Monoclonal Ab',
                'sort_order'          => 12,
            ],
            [
                'sm_code'             => 'PM_VITB12',
                'sm_name'             => 'Vitamin B12 1,000 mcg inj. + Folic acid',
                'category'            => 'pre_med_hypersensitivity',
                'default_dose'        => '1,000 mcg',
                'dose_options'        => json_encode(['1,000 mcg IM']),
                'default_route'       => 'IM',
                'default_instruction' => 'ฉีด IM ทุก 9 สัปดาห์ (ทุก 3 Cycles) ร่วมกับ Folic acid 1 tab PO OD สำหรับ Pemetrexed',
                'sort_order'          => 13,
            ],
            // Pre-hydration ใหม่
            [
                'sm_code'             => 'HYD_NSS500',
                'sm_name'             => '0.9% NaCl (NSS) 500 mL — Pre-hydration OPD',
                'category'            => 'pre_hydration',
                'default_dose'        => '500 mL',
                'dose_options'        => json_encode(['500 mL', '1,000 mL']),
                'default_route'       => 'IV drip',
                'default_instruction' => 'IV drip in 2 hr ก่อนให้ยาเคมีบำบัด (Cisplatin OPD)',
                'sort_order'          => 7,
            ],
            [
                'sm_code'             => 'HYD_NAHCO3',
                'sm_name'             => '7.5% NaHCO3 (Urine Alkalinization)',
                'category'            => 'pre_hydration',
                'default_dose'        => '50-100 mEq',
                'dose_options'        => json_encode(['50 mEq', '100 mEq']),
                'default_route'       => 'IV drip',
                'default_instruction' => 'ผสมในสารน้ำควบคุม Urine pH >= 7.0 ก่อนและระหว่างให้ High-Dose MTX',
                'sort_order'          => 8,
            ],
            // Post-medication ใหม่
            [
                'sm_code'             => 'POST_LV_RESCUE',
                'sm_name'             => 'Leucovorin (Calcium Folinate) Rescue',
                'category'            => 'post_medication',
                'default_dose'        => '15 mg/m2 q 6 hr',
                'dose_options'        => json_encode(['15 mg q 6 hr', '15 mg/m2 q 6 hr']),
                'default_route'       => 'IV / PO',
                'default_instruction' => 'เริ่มให้หลังเริ่ม High-Dose MTX 24 ชม. ต่อเนื่องจนระดับ MTX < 0.05-0.1 µM',
                'sort_order'          => 2,
            ],
            // Home-medication ใหม่ (เฉพาะที่ผ่านการอนุมัติ)
            [
                'sm_code'             => 'HM_FESO4',
                'sm_name'             => 'FeSO4 / FBC tab.',
                'category'            => 'home_med',
                'default_dose'        => '1 tab',
                'dose_options'        => json_encode(['1 tab bid pc', '1 tab od']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทานครั้งละ 1 เม็ด วันละ 2 ครั้ง หลังอาหาร (bid pc)',
                'sort_order'          => 12,
            ],
            [
                'sm_code'             => 'HM_FOLIC',
                'sm_name'             => 'Folic acid 5 mg tab.',
                'category'            => 'home_med',
                'default_dose'        => '1 tab',
                'dose_options'        => json_encode(['1 tab od']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทานครั้งละ 1 เม็ด วันละ 1 ครั้ง (od)',
                'sort_order'          => 13,
            ],
            [
                'sm_code'             => 'HM_SENOKOT',
                'sm_name'             => 'Senokot (Senna) tab.',
                'category'            => 'home_med',
                'default_dose'        => '2 tabs',
                'dose_options'        => json_encode(['2 tabs hs prn']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทานครั้งละ 2 เม็ด ก่อนนอน เวลามีอาการท้องผูก (prn for constipation)',
                'sort_order'          => 14,
            ],
            [
                'sm_code'             => 'HM_TRAMADOL',
                'sm_name'             => 'Tramadol 50 mg cap.',
                'category'            => 'home_med',
                'default_dose'        => '50 mg (1 cap)',
                'dose_options'        => json_encode(['50 mg (1 cap)']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทานครั้งละ 1 แคปซูล ทุก 6 ชม. เวลามีอาการปวด (prn q 6 hr for pain)',
                'sort_order'          => 15,
            ],
            [
                'sm_code'             => 'HM_PRED',
                'sm_name'             => 'Prednisolone 5 mg tab.',
                'category'            => 'home_med',
                'default_dose'        => '5 mg (1 tab)',
                'dose_options'        => json_encode(['5 mg bid pc', '10 mg od pc']),
                'default_route'       => 'PO',
                'default_instruction' => 'รับประทานครั้งละ 1 เม็ด วันละ 2 ครั้ง หลังอาหาร (ตามสูตร Mitoxantrone + Prednisolone)',
                'sort_order'          => 16,
            ],
        ];

        foreach ($extraSupportive as $sm) {
            DB::table('supportive_meds')->updateOrInsert(
                ['sm_code' => $sm['sm_code']],
                array_merge($sm, [
                    'is_active'  => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        // 3. นำเข้าสูตรยา Standing Order ทั้ง 76 สูตรจาก JSON ลง reg_h, reg_d, regimen_supportive_meds
        $jsonPath = database_path('seeders/data/spr_standing_orders.json');
        if (!file_exists($jsonPath)) {
            $this->command?->error("Missing JSON file: {$jsonPath}");
            return;
        }

        $regimens = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($regimens)) {
            $this->command?->error("Invalid JSON format in {$jsonPath}");
            return;
        }

        $insertedCount = 0;
        $updatedCount = 0;

        foreach ($regimens as $reg) {
            $rhCode    = $reg['rh_code'];
            $rhSetting = $reg['rh_setting'] ?? 'OPD';

            $existing = DB::table('reg_h')->where('rh_code', $rhCode)->first();
            if ($existing) {
                $rhId = $existing->rh_id;
                DB::table('reg_h')->where('rh_id', $rhId)->update([
                    'rh_setting' => $rhSetting,
                    'rh_used'    => 1,
                ]);
                DB::table('reg_d')->where('rd_id', $rhId)->delete();
                DB::table('regimen_supportive_meds')->where('rh_id', $rhId)->delete();
                $updatedCount++;
            } else {
                $rhId = DB::table('reg_h')->insertGetId([
                    'rh_code'    => $rhCode,
                    'rh_setting' => $rhSetting,
                    'rh_used'    => 1,
                    'rh_created' => now(),
                ]);
                $insertedCount++;
            }

            foreach ($reg['items'] as $idx => $it) {
                DB::table('reg_d')->insert([
                    'rd_id'       => $rhId,
                    'rd_orderno'  => (int) ($it['rd_orderno'] ?? ($idx + 1)),
                    'rd_medcode'  => $it['rd_medcode'],
                    'rd_meddose'  => (float) $it['rd_meddose'],
                    'rd_medunit'  => $it['rd_medunit'],
                    'rd_sol'      => $it['rd_sol'],
                    'rd_solvol'   => (float) $it['rd_solvol'],
                    'rd_medroute' => $it['rd_medroute'],
                    'rd_medtime'  => $it['rd_medtime'],
                    'rd_start'    => (int) ($it['rd_start'] ?? 1),
                    'rd_duration' => (int) ($it['rd_duration'] ?? 1),
                ]);
            }

            foreach ($reg['supportive_codes'] as $smCode) {
                DB::table('regimen_supportive_meds')->insert([
                    'rh_id'      => $rhId,
                    'sm_code'    => $smCode,
                    'is_default' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->command?->info("SPR Standing Order Import Complete: Inserted={$insertedCount}, Updated={$updatedCount}");
    }
}
