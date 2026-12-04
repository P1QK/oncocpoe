<?php

namespace Database\Seeders;

use App\Models\DispatchBatch;
use App\Models\Medcyto;
use App\Models\OncDayRecord;
use App\Models\OrderDetail;
use App\Models\OrderHeader;
use App\Models\OrderSupportiveMed;
use App\Models\RegimenHeader;
use App\Models\SupportiveMed;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoOrdersSeeder extends Seeder
{
    public function run(): void
    {
        $today = today();
        $todayStr = $today->format('Y-m-d');
        $datePrefix = $today->format('ymd');

        $medsMap = Medcyto::all()->keyBy('dg_code');
        $supMap  = SupportiveMed::all()->keyBy('sm_code');

        // โหลดสูตรยาทั้งหมดพร้อมรายละเอียดและยาสนับสนุน
        $regimens = RegimenHeader::with(['details', 'supportiveMeds'])
            ->where('rh_used', 1)
            ->get()
            ->keyBy('rh_code');

        $opdRegimens = $regimens->filter(fn ($r) => str_contains($r->rh_code, '(OPD)') && $r->details->isNotEmpty())->values();
        $ipdRegimens = $regimens->filter(fn ($r) => str_contains($r->rh_code, '(IPD)') && $r->details->isNotEmpty())->values();

        if ($opdRegimens->isEmpty() || $ipdRegimens->isEmpty()) {
            $this->command?->error('กรุณารัน SprStandingOrderSeeder ก่อนครับ');
            return;
        }

        // รายชื่อผู้ป่วยจำลอง 28 ราย คละหอผู้ป่วย (000–006) คละสูตรยา (OPD/IPD) และคละสถานะการทำงานจริง
        $patients = [
            // --- กลุ่มที่ 1: รอเภสัชกรรับคำสั่ง (8 ราย — แถวสีเหลือง) ---
            ['hn' => '6701001', 'name' => 'นางสมศรี ใจดีมาก',       'age' => 54, 'sex' => 'F', 'wt' => 58, 'ht' => 158, 'scr' => 0.8, 'ward' => '000', 'reg' => 'AC (OPD)',                'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'pending'],
            ['hn' => '6701002', 'name' => 'นายวิชัย สุขสวัสดิ์',      'age' => 63, 'sex' => 'M', 'wt' => 68, 'ht' => 170, 'scr' => 1.1, 'ward' => '001', 'reg' => 'FOLFIRI (IPD)',           'cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'pending'],
            ['hn' => '6701003', 'name' => 'นางสาวนภาวรรณ ศรีสุข',   'age' => 48, 'sex' => 'F', 'wt' => 54, 'ht' => 160, 'scr' => 0.7, 'ward' => '004', 'reg' => 'CarboPaclitaxel (OPD)',   'cycle' => 4, 'red' => 0,  'reason' => null, 'stage' => 'pending'],
            ['hn' => '6701004', 'name' => 'นายประเสริฐ ทองคำ',       'age' => 67, 'sex' => 'M', 'wt' => 64, 'ht' => 166, 'scr' => 1.3, 'ward' => '003', 'reg' => 'FOLFOX4MDCUIPD (IPD)',    'cycle' => 5, 'red' => 20, 'reason' => 'Peripheral neuropathy Grade 2 — ลดขนาด Oxaliplatin 20%', 'stage' => 'pending'],
            ['hn' => '6701005', 'name' => 'นางมาลี แสงจันทร์',       'age' => 59, 'sex' => 'F', 'wt' => 61, 'ht' => 156, 'scr' => 0.9, 'ward' => '000', 'reg' => 'Herceptin (OPD)',         'cycle' => 6, 'red' => 0,  'reason' => null, 'stage' => 'pending'],
            ['hn' => '6701006', 'name' => 'นายสมศักดิ์ มั่นคง',       'age' => 71, 'sex' => 'M', 'wt' => 60, 'ht' => 165, 'scr' => 1.2, 'ward' => '005', 'reg' => 'CisGem (IPD)',            'cycle' => 2, 'red' => 15, 'reason' => 'ผู้ป่วยสูงอายุ eGFR ลดลงเล็กน้อย', 'stage' => 'pending'],
            ['hn' => '6701007', 'name' => 'นางยุพิน พงษ์สุวรรณ',     'age' => 51, 'sex' => 'F', 'wt' => 56, 'ht' => 159, 'scr' => 0.8, 'ward' => '002', 'reg' => 'FAC (IPD)',               'cycle' => 1, 'red' => 0,  'reason' => null, 'stage' => 'pending'],
            ['hn' => '6701008', 'name' => 'นายอำนาจ รุ่งเรือง',       'age' => 56, 'sex' => 'M', 'wt' => 72, 'ht' => 172, 'scr' => 1.0, 'ward' => '000', 'reg' => 'XELOX (OPD)',             'cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'pending'],

            // --- กลุ่มที่ 2: รับคำสั่งแล้ว กำลังเตรียม/รอผสม (6 ราย — แถวสีแดงอ่อนในหน้าเภสัชฯ + อยู่ในคิวจัดส่ง) ---
            ['hn' => '6701009', 'name' => 'นางกัลยาณี วงศ์สว่าง',    'age' => 45, 'sex' => 'F', 'wt' => 52, 'ht' => 157, 'scr' => 0.7, 'ward' => '000', 'reg' => 'EC (OPD)',                'cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'confirmed'],
            ['hn' => '6701010', 'name' => 'นายสุรชัย เจริญพร',       'age' => 62, 'sex' => 'M', 'wt' => 66, 'ht' => 168, 'scr' => 1.0, 'ward' => '001', 'reg' => 'Cis + 5 FU (IPD)',        'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'confirmed'],
            ['hn' => '6701011', 'name' => 'นางพรทิพย์ ศิริวัฒน์',     'age' => 58, 'sex' => 'F', 'wt' => 60, 'ht' => 161, 'scr' => 0.9, 'ward' => '004', 'reg' => 'CarboGem (OPD)',          'cycle' => 4, 'red' => 0,  'reason' => null, 'stage' => 'confirmed'],
            ['hn' => '6701012', 'name' => 'นายมานะ ปัญญาดี',         'age' => 49, 'sex' => 'M', 'wt' => 70, 'ht' => 174, 'scr' => 0.9, 'ward' => '006', 'reg' => 'BEP (IPD)',               'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'confirmed'],
            ['hn' => '6701013', 'name' => 'นางวันเพ็ญ ลีลาวดี',      'age' => 65, 'sex' => 'F', 'wt' => 55, 'ht' => 155, 'scr' => 1.1, 'ward' => '000', 'reg' => 'GemOx (OPD)',             'cycle' => 3, 'red' => 10, 'reason' => 'Platelet 95,000 — ลดขนาด 10%', 'stage' => 'confirmed'],
            ['hn' => '6701014', 'name' => 'นายเกรียงไกร นาคทอง',     'age' => 53, 'sex' => 'M', 'wt' => 69, 'ht' => 171, 'scr' => 1.0, 'ward' => '003', 'reg' => 'FOLFIRINOX (IPD)',        'cycle' => 2, 'red' => 20, 'reason' => 'Modified FOLFIRINOX ลด 20% ป้องกัน Neutropenia', 'stage' => 'confirmed'],

            // --- กลุ่มที่ 3: เตรียมยาเสร็จแล้ว รอออกใบนำส่ง (6 ราย — พร้อมติ๊กส่งในหน้า Batch Dispatch) ---
            ['hn' => '6701015', 'name' => 'นางสุดารัตน์ มีชัย',       'age' => 50, 'sex' => 'F', 'wt' => 57, 'ht' => 158, 'scr' => 0.8, 'ward' => '000', 'reg' => 'Weekly Paclitaxel (OPD)', 'cycle' => 5, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],
            ['hn' => '6701016', 'name' => 'นายบุญมี อินทร์แก้ว',      'age' => 64, 'sex' => 'M', 'wt' => 63, 'ht' => 167, 'scr' => 1.1, 'ward' => '001', 'reg' => 'CE (IPD)',                'cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],
            ['hn' => '6701017', 'name' => 'นางวิไลลักษณ์ ดวงดี',     'age' => 57, 'sex' => 'F', 'wt' => 62, 'ht' => 160, 'scr' => 0.8, 'ward' => '002', 'reg' => 'CarboGem (IPD)',          'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],
            ['hn' => '6701018', 'name' => 'นายธนากร วัฒนกุล',        'age' => 42, 'sex' => 'M', 'wt' => 75, 'ht' => 176, 'scr' => 0.9, 'ward' => '005', 'reg' => 'AI (IPD)',                'cycle' => 1, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],
            ['hn' => '6701019', 'name' => 'นางสาวอรุณี บุญเลิศ',     'age' => 47, 'sex' => 'F', 'wt' => 53, 'ht' => 162, 'scr' => 0.7, 'ward' => '000', 'reg' => 'FEC (OPD)',               'cycle' => 4, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],
            ['hn' => '6701020', 'name' => 'นายสมพงษ์ แก้วมณี',       'age' => 60, 'sex' => 'M', 'wt' => 65, 'ht' => 169, 'scr' => 1.0, 'ward' => '003', 'reg' => 'FLO (IPD)',               'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'prepped'],

            // --- กลุ่มที่ 4: ออกใบนำส่งรอบเช้าแล้ว กำลังส่งยาไปหอผู้ป่วย (4 ราย — Batch DISP-yymmdd-001) ---
            ['hn' => '6701021', 'name' => 'นางปราณี ทองดี',          'age' => 55, 'sex' => 'F', 'wt' => 59, 'ht' => 157, 'scr' => 0.8, 'ward' => '000', 'reg' => 'CarboDocetaxel (OPD)',    'cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'dispatched'],
            ['hn' => '6701022', 'name' => 'นายจำรัส พูลสวัสดิ์',      'age' => 68, 'sex' => 'M', 'wt' => 61, 'ht' => 164, 'scr' => 1.2, 'ward' => '001', 'reg' => 'CisVinorelbine (IPD)',    'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'dispatched'],
            ['hn' => '6701023', 'name' => 'นางจินตนา รัตนโชติ',      'age' => 52, 'sex' => 'F', 'wt' => 58, 'ht' => 160, 'scr' => 0.8, 'ward' => '004', 'reg' => 'LiposomalDoxorubicin (OPD)', 'cycle' => 3, 'red' => 0, 'reason' => null, 'stage' => 'dispatched'],
            ['hn' => '6701024', 'name' => 'นายไพศาล ชัยชนะ',         'age' => 61, 'sex' => 'M', 'wt' => 70, 'ht' => 170, 'scr' => 1.0, 'ward' => '006', 'reg' => 'AFLIBERCEPT+mFOLFIRI (IPD)', 'cycle' => 2, 'red' => 0, 'reason' => null, 'stage' => 'dispatched'],

            // --- กลุ่มที่ 5: พยาบาลรับและบริหารยาครบแล้ว (3 ราย — มีเวลา TAT ครบ 5 ขั้นตอน + เวลาเริ่ม–จบ) ---
            ['hn' => '6701025', 'name' => 'นางลัดดา สิทธิโชค',       'age' => 46, 'sex' => 'F', 'wt' => 55, 'ht' => 158, 'scr' => 0.7, 'ward' => '000', 'reg' => 'AC (OPD)',                'cycle' => 4, 'red' => 0,  'reason' => null, 'stage' => 'administered'],
            ['hn' => '6701026', 'name' => 'นายวรพจน์ อภิรักษ์',      'age' => 58, 'sex' => 'M', 'wt' => 67, 'ht' => 172, 'scr' => 1.0, 'ward' => '001', 'reg' => 'CisGemBiliaryTract (OPD)','cycle' => 3, 'red' => 0,  'reason' => null, 'stage' => 'administered'],
            ['hn' => '6701027', 'name' => 'นางศิริพร เมืองทอง',      'age' => 63, 'sex' => 'F', 'wt' => 60, 'ht' => 156, 'scr' => 0.9, 'ward' => '002', 'reg' => 'CarboPemetrexate (OPD)',  'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'administered'],

            // --- กลุ่มที่ 6: ยกเลิกคำสั่งใช้ยาแล้ว (1 ราย — Soft Cancel แสดงตัวอย่าง Audit Trail) ---
            ['hn' => '6701028', 'name' => 'นายสมหมาย เพชรรัตน์',     'age' => 66, 'sex' => 'M', 'wt' => 62, 'ht' => 166, 'scr' => 1.5, 'ward' => '003', 'reg' => 'Cisplatin (IPD)',         'cycle' => 2, 'red' => 0,  'reason' => null, 'stage' => 'cancelled'],
        ];

        $batchNo = 'DISP-' . $datePrefix . '-001';
        $dispatchedBatchPatients = 0;
        $dispatchedBatchBags = 0;

        DB::transaction(function () use ($patients, $today, $todayStr, $datePrefix, $medsMap, $supMap, $regimens, $opdRegimens, $ipdRegimens, $batchNo, &$dispatchedBatchPatients, &$dispatchedBatchBags) {
            foreach ($patients as $idx => $p) {
                $orId = 'OR' . $datePrefix . '09' . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT);

                // ป้องกันการ seed ซ้ำหากรันอีกรอบ
                if (OrderHeader::where('or_id', $orId)->exists()) {
                    continue;
                }

                // หาสูตรยาที่ตรงชื่อ หรือ fallback ตาม OPD/IPD
                $reg = $regimens->get($p['reg']);
                if (!$reg) {
                    $reg = ($p['ward'] === '000')
                        ? $opdRegimens[$idx % $opdRegimens->count()]
                        : $ipdRegimens[$idx % $ipdRegimens->count()];
                }

                // คำนวณ BSA (Mosteller) & GFR (Cockcroft-Gault)
                $bsa = round(sqrt(($p['ht'] * $p['wt']) / 3600), 2);
                $gfr = ((140 - $p['age']) * $p['wt']) / (72 * $p['scr']);
                if ($p['sex'] === 'F') {
                    $gfr *= 0.85;
                }
                $gfr = round($gfr, 1);

                $stage = $p['stage'];
                $isCancelled = ($stage === 'cancelled');
                $isConfirmed = in_array($stage, ['confirmed', 'prepped', 'dispatched', 'administered'], true);
                $isPrepped   = in_array($stage, ['prepped', 'dispatched', 'administered'], true);
                $isDispatch  = in_array($stage, ['dispatched', 'administered'], true);
                $isAdmin     = ($stage === 'administered');

                // จำลองเวลาตามจริง (เริ่มสั่งยา 08:00 เป็นต้นไป)
                $createdAt   = $today->copy()->setTime(8, 0)->addMinutes($idx * 4);
                $confirmedAt = $isConfirmed ? $createdAt->copy()->addMinutes(12 + ($idx % 10)) : null;
                $preparedAt  = $isPrepped ? $confirmedAt->copy()->addMinutes(28 + ($idx % 15)) : null;
                $dispatchedAt = $isDispatch ? $preparedAt->copy()->addMinutes(10 + ($idx % 8)) : null;
                $adminStartAt = $isAdmin ? $dispatchedAt->copy()->addMinutes(15 + ($idx % 10)) : null;
                $adminEndAt   = $isAdmin ? $adminStartAt->copy()->addMinutes(65 + ($idx % 30)) : null;

                OrderHeader::create([
                    'or_id'              => $orId,
                    'or_guid'            => (string) Str::uuid(),
                    'or_hn'              => $p['hn'],
                    'or_patname'         => $p['name'],
                    'or_age'             => $p['age'],
                    'or_sex'             => $p['sex'],
                    'or_wt'              => $p['wt'],
                    'or_ht'              => $p['ht'],
                    'or_bsa'             => $bsa,
                    'or_scr'             => $p['scr'],
                    'or_gfr'             => $gfr,
                    'or_reg_code'        => $reg->rh_code,
                    'or_cycle'           => $p['cycle'],
                    'or_date'            => $todayStr,
                    'or_created_at'      => $createdAt,
                    'or_prnflag'         => 1,
                    'or_chkflag'         => $isConfirmed ? 1 : 0,
                    'or_prepflag'        => $isPrepped ? 1 : 0,
                    'or_sendflag'        => $isAdmin ? 1 : 0,
                    'or_ward'            => $p['ward'],
                    'or_daily'           => $isConfirmed ? 1 : 0,
                    'or_hold'            => 0,
                    'or_confirm'         => $isConfirmed ? 1 : 0,
                    'or_cancel'          => $isCancelled ? 1 : 0,
                    'or_cancel_reason'   => $isCancelled ? 'ผู้ป่วยมีไข้สูง 38.5°C และ ANC 850 — เลื่อนรับยาเคมีบำบัด 1 สัปดาห์' : null,
                    'or_cancelled_by'    => $isCancelled ? '[แพทย์] นพ. สมชาย รักษาดี' : null,
                    'or_cancelled_at'    => $isCancelled ? $createdAt->copy()->addMinutes(20) : null,
                    'or_adjust_percent'  => $p['red'],
                    'or_adjust_reason'   => $p['reason'],
                    'or_doctor_id'       => 3,
                    'or_doctor_name'     => 'นพ. สมชาย รักษาดี',
                    'or_pharmacist_id'   => $isConfirmed ? 4 : null,
                    'or_pharmacist_name' => $isConfirmed ? 'ภญ. พิมพ์ชนก เตรียมยาแม่น' : null,
                    'or_confirmed_at'    => $confirmedAt,
                ]);

                // สร้าง order_d และ onc_dayrecord จากสูตร Regimen
                $orderBagCount = 0;
                foreach ($reg->details->sortBy('rd_orderno')->values() as $dIdx => $rd) {
                    $med = $medsMap->get($rd->rd_medcode);
                    $conc = ($med && $med->dg_conc > 0) ? (float) $med->dg_conc : 1.0;

                    // คำนวณขนาดยาตามหน่วย
                    if ($rd->rd_medunit === '04') {
                        $stdDose = round((float) $rd->rd_meddose * ($gfr + 25), 2);
                    } elseif ($rd->rd_medunit === '07') {
                        $stdDose = round((float) $rd->rd_meddose * $p['wt'], 2);
                    } elseif (in_array($rd->rd_medunit, ['01', '06'], true)) {
                        $stdDose = round((float) $rd->rd_meddose, 2);
                    } else {
                        $stdDose = round((float) $rd->rd_meddose * $bsa, 2);
                    }

                    $finalDose = round($stdDose * (1 - ($p['red'] / 100)), 2);
                    if ($finalDose <= 0) {
                        $finalDose = max(1, $stdDose);
                    }

                    $workingVol = round($finalDose / $conc, 2);
                    $solVol = (float) ($rd->rd_solvol ?? 0);

                    // ใส่ตัวอย่างสารผสมในขวด (Additive) ให้เคส Cisplatin เพื่อโชว์ความสามารถ v2.0
                    $additives = null;
                    $addVol = 0;
                    if ($rd->rd_medcode === 'CISPL' && $idx % 2 === 0) {
                        $additives = [
                            ['code' => 'MANN20', 'name' => '20% Mannitol', 'dose' => '100', 'unit' => 'mL', 'vol_ml' => 100],
                            ['code' => 'KCL',    'name' => 'Potassium Chloride (KCl)', 'dose' => '20', 'unit' => 'mEq', 'vol_ml' => 10],
                        ];
                        $addVol = 110;
                    }

                    $totalVol = round($solVol + $workingVol + $addVol, 2);
                    $startDayOffset = max(0, ((int) ($rd->rd_start ?: 1)) - 1);
                    $duration = max(1, (int) ($rd->rd_duration ?: 1));
                    $startDate = $today->copy()->addDays($startDayOffset);
                    $stopDate  = $startDate->copy()->addDays($duration - 1);

                    OrderDetail::create([
                        'or_id'         => $orId,
                        'or_medcode'    => $rd->rd_medcode,
                        'or_std_dose'   => $stdDose,
                        'or_reduce_pct' => $p['red'],
                        'or_meddose'    => $finalDose,
                        'or_medunit'    => $rd->rd_medunit ?: '01',
                        'or_soln'       => $rd->rd_sol ?: 'NSS',
                        'or_medroute'   => $rd->rd_medroute ?: '01',
                        'or_solvol'     => $solVol,
                        'or_additives'  => $additives,
                        'or_medtime'    => $rd->rd_medtime ?: '03',
                        'or_orderno'    => (int) ($rd->rd_orderno ?: ($dIdx + 1)),
                        'or_bag_group'  => $rd->rd_bag_group,
                        'or_start'      => $startDate->format('Y-m-d'),
                        'or_stop'       => $stopDate->format('Y-m-d'),
                        'or_duration'   => $duration,
                        'or_working'    => $workingVol,
                        'or_totalvol'   => $totalVol,
                        'or_cf'         => $isConfirmed ? 1 : 0,
                        'or_hold'       => 0,
                        'or_discont'    => $isCancelled ? 1 : 0,
                    ]);

                    if ($isConfirmed) {
                        $curr = $startDate->copy();
                        $dayIdx = 1;
                        while ($curr->lte($stopDate)) {
                            $isTodayRow = ($curr->format('Y-m-d') === $todayStr);
                            if ($isTodayRow) {
                                $orderBagCount++;
                            }
                            OncDayRecord::create([
                                'or_check'           => 1,
                                'or_prep'            => ($isTodayRow && $isPrepped) ? 1 : 0,
                                'or_dispatch'        => ($isTodayRow && $isDispatch) ? 1 : 0,
                                'or_dispatch_batch'  => ($isTodayRow && $stage === 'dispatched') ? $batchNo : null,
                                'or_prepared_at'     => ($isTodayRow && $isPrepped) ? $preparedAt : null,
                                'or_dispatched_at'   => ($isTodayRow && $isDispatch) ? $dispatchedAt : null,
                                'or_dispatched_by'   => ($isTodayRow && $isDispatch) ? 'ภญ. พิมพ์ชนก เตรียมยาแม่น' : null,
                                'or_send'            => ($isTodayRow && $isAdmin) ? 1 : 0,
                                'or_administered_at' => ($isTodayRow && $isAdmin) ? $adminStartAt : null,
                                'or_admin_end_at'    => ($isTodayRow && $isAdmin) ? $adminEndAt : null,
                                'or_administered_by' => ($isTodayRow && $isAdmin) ? 'พย. กัลยา ดูแลใกล้ชิด' : null,
                                'or_admin_note'      => ($isTodayRow && $isAdmin) ? 'ให้ยาครบตามเวลา ผู้ป่วยไม่พบอาการแพ้' : null,
                                'or_id'              => $orId,
                                'or_medcode'         => $rd->rd_medcode,
                                'or_meddose'         => $finalDose,
                                'or_medunit'         => $rd->rd_medunit ?: '01',
                                'or_soln'            => $rd->rd_sol ?: 'NSS',
                                'or_medroute'        => $rd->rd_medroute ?: '01',
                                'or_solvol'          => $solVol,
                                'or_additives'       => $additives,
                                'or_medtime'         => $rd->rd_medtime ?: '03',
                                'or_orderno'         => (int) ($rd->rd_orderno ?: ($dIdx + 1)),
                                'or_bag_group'       => $rd->rd_bag_group,
                                'or_daterec'         => $curr->format('Y-m-d'),
                                'or_start'           => $startDate->format('Y-m-d'),
                                'or_stop'            => $stopDate->format('Y-m-d'),
                                'or_working'         => $workingVol,
                                'or_totalvol'        => $totalVol,
                                'or_text'            => "Day {$dayIdx}/{$duration}",
                                'or_recstamp'        => $confirmedAt,
                                'or_hold'            => 0,
                                'or_discont'         => 0,
                            ]);
                            $curr->addDay();
                            $dayIdx++;
                        }
                    }
                }

                if ($stage === 'dispatched') {
                    $dispatchedBatchPatients++;
                    $dispatchedBatchBags += max(1, $orderBagCount);
                }

                // คัดลอกยาสนับสนุน (Pre-med, Hydration, Post-med, Home-med) จากสูตรยา
                foreach ($reg->supportiveMeds as $sIdx => $rsm) {
                    $master = $supMap->get($rsm->sm_code);
                    if (!$master) {
                        continue;
                    }
                    OrderSupportiveMed::create([
                        'or_id'       => $orId,
                        'sm_code'     => $master->sm_code,
                        'sm_name'     => $master->sm_name,
                        'category'    => $master->category,
                        'dose'        => $rsm->override_dose ?: $master->default_dose,
                        'route'       => $rsm->override_route ?: $master->default_route,
                        'instruction' => $rsm->override_instruction ?: $master->default_instruction,
                        'sort_order'  => $sIdx + 1,
                    ]);
                }
            }

            // สร้างใบนำส่งยารอบเช้า (Batch 1) สำหรับ 4 เคสที่อยู่ในสถานะ dispatched
            if ($dispatchedBatchPatients > 0 && !DispatchBatch::where('batch_no', $batchNo)->exists()) {
                DispatchBatch::create([
                    'batch_no'       => $batchNo,
                    'dispatch_date'  => $todayStr,
                    'patients_count' => $dispatchedBatchPatients,
                    'bags_count'     => $dispatchedBatchBags,
                    'dispatched_by'  => 'ภญ. พิมพ์ชนก เตรียมยาแม่น',
                    'runner_name'    => 'นายสมคิด นำส่งไว',
                    'note'           => 'รอบเช้า 09:30 น. (กระเป๋าควบคุมอุณหภูมิ)',
                    'dispatched_at'  => $today->copy()->setTime(9, 30),
                ]);
            }
        });

        $this->command?->info('DemoOrdersSeeder Complete: Seeded 28 realistic oncology patient orders across all 7 wards & workflow stages!');
    }
}
