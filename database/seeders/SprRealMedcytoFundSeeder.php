<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SprRealMedcytoFundSeeder extends Seeder
{
    public function run(): void
    {
        // 1. คืนค่ารหัสยาในใบสั่งยาที่เคยถูกแปลงเป็นรหัสจำลอง UC-/SSO-/฿฿- กลับเป็นรหัสต้นแบบ (กรณีเป็นยา ED พื้นฐาน)
        $autoCodes = DB::table('medcyto')
            ->where(function ($q) {
                $q->where('dg_code', 'like', 'UC-%')
                  ->orWhere('dg_code', 'like', 'SSO-%')
                  ->orWhere('dg_code', 'like', '฿฿-%');
            })
            ->get();

        foreach ($autoCodes as $ac) {
            $base = $ac->dg_base_code ?: preg_replace('/^(UC-|SSO-|฿฿-)/u', '', $ac->dg_code);
            if ($base && $base !== $ac->dg_code) {
                DB::table('order_d')->where('or_medcode', $ac->dg_code)->update(['or_medcode' => $base]);
                DB::table('onc_dayrecord')->where('or_medcode', $ac->dg_code)->update(['or_medcode' => $base]);
            }
        }

        // 2. ลบรหัสจำลอง UC- / SSO- / ฿฿- ที่เคยสร้างอัตโนมัติออกทั้งหมด
        // เพื่อให้เฉพาะยาที่ต้องแยกตามสิทธิการรักษาจริงของ รพ.สวรรค์ประชารักษ์ เท่านั้นที่มีรหัสแยกตามกองทุน
        DB::table('medcyto')
            ->where(function ($q) {
                $q->where('dg_code', 'like', 'UC-%')
                  ->orWhere('dg_code', 'like', 'SSO-%')
                  ->orWhere('dg_code', 'like', '฿฿-%');
            })
            ->delete();

        // 3. นำเข้ารายการยาจริงตามบัญชี รพ.สวรรค์ประชารักษ์ (จาก CSV ของผู้ใช้)
        // หมายเหตุ: ค่าใน CSV เป็น (mg/vial, mL/vial) จึงแปลงเป็น dg_conc = round(mg / vol, 2) mg/mL
        $realDrugs = [
            // --- กลุ่มที่ 1: Trastuzumab 440 mg (แยกครบ 4 กองทุน: CSMBS/OCPA, UC, SSO, ฿฿) ---
            ['dg_code' => 'HZMOCPA', 'dg_base_code' => 'TRAST', 'dg_fund_code' => 'CSMBS', 'dg_name' => 'HERZuMa-OCPA-Trastuzumab',      'dg_brand' => 'Herzuma',       'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'HZMUC',   'dg_base_code' => 'TRAST', 'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Herzuma (Trastuzumab)',    'dg_brand' => 'Herzuma-UC',    'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'OGVUC',   'dg_base_code' => 'TRAST', 'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Ogivri (Trastuzumab)',     'dg_brand' => 'Ogivri-UC',     'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'HZMSSO',  'dg_base_code' => 'TRAST', 'dg_fund_code' => 'SSS',   'dg_name' => 'SSO - Trazimera/Herzuma',       'dg_brand' => 'Herzuma-SSO',   'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'OGVSSO',  'dg_base_code' => 'TRAST', 'dg_fund_code' => 'SSS',   'dg_name' => 'SSO - Ogivri (Trastuzumab)',    'dg_brand' => 'Ogivri-SSO',    'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'HZMBB',   'dg_base_code' => 'TRAST', 'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Herzuma (Trastuzumab)',    'dg_brand' => 'Herzuma - $$',  'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'OGRB',    'dg_base_code' => 'TRAST', 'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Ogivri (Trastuzumab)',     'dg_brand' => 'Ogivri',        'mg' => 440.0,  'vol' => 20.95],
            ['dg_code' => 'TTZMSC',  'dg_base_code' => 'TTZMSC','dg_fund_code' => 'CSMBS', 'dg_name' => 'Trastuzumab SC (Herceptin)',    'dg_brand' => 'Herceptin',     'mg' => 600.0,  'vol' => 5.0],

            // --- กลุ่มที่ 2: Rituximab 500 mg (แยกครบ 4 กองทุน: CSMBS/OCPA, UC, SSO, ฿฿) ---
            ['dg_code' => 'RTXM',    'dg_base_code' => 'RTXM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Rituximab (Truxima/Mabthera)',  'dg_brand' => 'Mabthera',      'mg' => 500.0,  'vol' => 50.0],
            ['dg_code' => 'RTXOCPA', 'dg_base_code' => 'RTXM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Rituximab - OCPA (Truxima)',    'dg_brand' => 'Truxima',       'mg' => 500.0,  'vol' => 50.0],
            ['dg_code' => 'RTXMUC',  'dg_base_code' => 'RTXM',  'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Rituximab (Redditux)',     'dg_brand' => 'Redditux',      'mg' => 500.0,  'vol' => 50.0],
            ['dg_code' => 'RTXMSSO', 'dg_base_code' => 'RTXM',  'dg_fund_code' => 'SSS',   'dg_name' => 'SSO - Rituximab (Truxima)',     'dg_brand' => 'Truxima',       'mg' => 500.0,  'vol' => 50.0],
            ['dg_code' => 'RTXMB',   'dg_base_code' => 'RTXM',  'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Rituximab (Rixathon)',     'dg_brand' => 'Rixathorn',     'mg' => 500.0,  'vol' => 50.0],
            ['dg_code' => 'RTXMSC',  'dg_base_code' => 'RTXMSC','dg_fund_code' => 'CSMBS', 'dg_name' => 'Rituximab SC',                  'dg_brand' => 'Mabthera',      'mg' => 1400.0, 'vol' => 11.0],

            // --- กลุ่มที่ 3: Bevacizumab 100 mg (แยก CSMBS vs UC) ---
            ['dg_code' => 'ABEMY',   'dg_base_code' => 'BEVA',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Bevacizumab (Abevmy)',          'dg_brand' => 'Abevmy',        'mg' => 100.0,  'vol' => 4.0],
            ['dg_code' => 'ABMU',    'dg_base_code' => 'BEVA',  'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Bevacizumab (Abevmy)',     'dg_brand' => 'Abevmy-UC',     'mg' => 100.0,  'vol' => 4.0],
            ['dg_code' => 'BVO1',    'dg_base_code' => 'BEVA',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Bevacizumab (Mvasi)',           'dg_brand' => 'Mvasi',         'mg' => 100.0,  'vol' => 4.0],
            ['dg_code' => 'BVO2',    'dg_base_code' => 'BEVA',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Bevacizumab (Avegra)',          'dg_brand' => 'Avegra',        'mg' => 100.0,  'vol' => 4.0],

            // --- กลุ่มที่ 4: Docetaxel 80 mg (แยก ED/CSMBS vs UC) ---
            ['dg_code' => 'DCTX',    'dg_base_code' => 'DOCE',  'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Docetaxel (Daxotel)',      'dg_brand' => 'Daxotel',       'mg' => 80.0,   'vol' => 4.0],
            ['dg_code' => 'DCTXNED', 'dg_base_code' => 'DOCE',  'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Docetaxel NED',            'dg_brand' => 'Docetaxel NED', 'mg' => 80.0,   'vol' => 4.0],

            // --- กลุ่มที่ 5: Pemetrexed 500 mg (แยก CSMBS vs ฿฿) ---
            ['dg_code' => 'PMTB',    'dg_base_code' => 'PEME',  'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Pemetrexed (Kabi)',        'dg_brand' => 'Pemetrexed Kabi','mg' => 500.0, 'vol' => 20.0],

            // --- กลุ่มที่ 6: Bortezomib 3.5 mg (แยก CSMBS vs UC) ---
            ['dg_code' => 'BTZM',    'dg_base_code' => 'BTZM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Bortezomib (Pfizer)',           'dg_brand' => 'Bortezomib Pfizer','mg' => 3.5, 'vol' => 1.4],
            ['dg_code' => 'BTZFREE', 'dg_base_code' => 'BTZM',  'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Bortezomib (Kabi)',        'dg_brand' => 'Bortezomib Kabi',  'mg' => 3.5, 'vol' => 1.4],

            // --- กลุ่มที่ 7: Daratumumab IV (แยก โครงการ/CSMBS vs ฿฿) ---
            ['dg_code' => 'DRTMF',   'dg_base_code' => 'DRTM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Daratumumab IV (โครงการ)',      'dg_brand' => 'Darzalex',      'mg' => 20.0,   'vol' => 1.0],
            ['dg_code' => 'DRTMI',   'dg_base_code' => 'DRTM',  'dg_fund_code' => 'SELF',  'dg_name' => '฿฿ - Daratumumab IV',           'dg_brand' => 'Darzalex',      'mg' => 20.0,   'vol' => 1.0],
            ['dg_code' => 'DRTMM',   'dg_base_code' => 'DRTMM', 'dg_fund_code' => 'CSMBS', 'dg_name' => 'Daratumumab SC',                'dg_brand' => 'Darzalex',      'mg' => 1800.0, 'vol' => 15.0],

            // --- กลุ่มที่ 8: Infliximab 100 mg (แยก CSMBS vs UC) ---
            ['dg_code' => 'RMCI',    'dg_base_code' => 'RMCI',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Infliximab (Remicade)',         'dg_brand' => 'Remicade',      'mg' => 100.0,  'vol' => 10.0],
            ['dg_code' => 'IFXMUC',  'dg_base_code' => 'RMCI',  'dg_fund_code' => 'UCS',   'dg_name' => 'UC - Infliximab',               'dg_brand' => 'Infliximab-UC', 'mg' => 100.0,  'vol' => 10.0],

            // --- ยามุ่งเป้า / เคมีบำบัดเฉพาะทางเพิ่มเติมจากบัญชี รพ. (ไม่ต้องแยกรหัสกองทุน) ---
            ['dg_code' => 'ABXI',    'dg_base_code' => 'ABXI',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Nab-paclitaxel (Abraxane)',     'dg_brand' => 'Abraxane',      'mg' => 100.0,  'vol' => 20.0],
            ['dg_code' => 'BDMT100', 'dg_base_code' => 'BDMT100','dg_fund_code'=> 'CSMBS', 'dg_name' => 'Bendamustine',                  'dg_brand' => 'Bendamustine',  'mg' => 100.0,  'vol' => 40.0],
            ['dg_code' => 'CBZTX',   'dg_base_code' => 'CBZTX', 'dg_fund_code' => 'CSMBS', 'dg_name' => 'Cabazitaxel (Jevtana)',         'dg_brand' => 'Jevtana',       'mg' => 60.0,   'vol' => 6.0],
            ['dg_code' => 'DVLM',    'dg_base_code' => 'DVLM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Durvalumab (Imfinzi)',          'dg_brand' => 'Imfinzi',       'mg' => 500.0,  'vol' => 10.0],
            ['dg_code' => 'ERBL',    'dg_base_code' => 'ERBL',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Eribulin (Halaven)',            'dg_brand' => 'Halaven',       'mg' => 1.0,    'vol' => 2.0],
            ['dg_code' => 'FDRB',    'dg_base_code' => 'FDRB',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Fludarabine',                   'dg_brand' => 'Fludara',       'mg' => 50.0,   'vol' => 2.0],
            ['dg_code' => 'MPLI',    'dg_base_code' => 'MPLI',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Melphalan',                     'dg_brand' => 'Melphalan',     'mg' => 50.0,   'vol' => 10.0],
            ['dg_code' => 'NVLM',    'dg_base_code' => 'NVLM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Nivolumab (Opdivo)',            'dg_brand' => 'Opdivo',        'mg' => 100.0,  'vol' => 10.0],
            ['dg_code' => 'PBLZM',   'dg_base_code' => 'PBLZM', 'dg_fund_code' => 'CSMBS', 'dg_name' => 'Pembrolizumab (Keytruda)',      'dg_brand' => 'Keytruda',      'mg' => 100.0,  'vol' => 4.0],
            ['dg_code' => 'PNTMM',   'dg_base_code' => 'PNTMM', 'dg_fund_code' => 'CSMBS', 'dg_name' => 'Panitumumab (Vectibix)',        'dg_brand' => 'Vectibix',      'mg' => 100.0,  'vol' => 5.0],
            ['dg_code' => 'PTZM',    'dg_base_code' => 'PTZM',  'dg_fund_code' => 'CSMBS', 'dg_name' => 'Pertuzumab (Perjeta)',          'dg_brand' => 'Perjeta',       'mg' => 420.0,  'vol' => 14.0],
            ['dg_code' => 'TCT',     'dg_base_code' => 'TCT',   'dg_fund_code' => 'CSMBS', 'dg_name' => 'Atezolizumab (Tecentriq)',      'dg_brand' => 'Tecentriq',     'mg' => 1200.0, 'vol' => 20.0],
            ['dg_code' => 'TDMI100', 'dg_base_code' => 'TDMI100','dg_fund_code'=> 'CSMBS', 'dg_name' => 'Trastuzumab Emtansine (Kadcyla)','dg_brand' => 'Kadcyla',      'mg' => 100.0,  'vol' => 5.0],
            ['dg_code' => 'VDS',     'dg_base_code' => 'VDS',   'dg_fund_code' => 'CSMBS', 'dg_name' => 'Azacitidine (Vidaza)',          'dg_brand' => 'Vidaza',        'mg' => 100.0,  'vol' => 4.0],
            ['dg_code' => 'YVI',     'dg_base_code' => 'YVI',   'dg_fund_code' => 'CSMBS', 'dg_name' => 'Ipilimumab (Yervoy)',           'dg_brand' => 'Yervoy',        'mg' => 50.0,   'vol' => 10.0],
            ['dg_code' => 'ZVD',     'dg_base_code' => 'ZVD',   'dg_fund_code' => 'CSMBS', 'dg_name' => 'Idarubicin (Zavedos)',          'dg_brand' => 'Zavidos',       'mg' => 10.0,   'vol' => 10.0],
        ];

        foreach ($realDrugs as $d) {
            $conc = ($d['vol'] > 0) ? round($d['mg'] / $d['vol'], 2) : 1.0;
            $exists = DB::table('medcyto')->where('dg_code', $d['dg_code'])->exists();

            $payload = [
                'dg_base_code' => $d['dg_base_code'],
                'dg_fund_code' => $d['dg_fund_code'],
                'dg_is_active' => true,
                'dg_name'      => $d['dg_name'],
                'dg_brand'     => $d['dg_brand'],
                'dg_conc'      => $conc,
                'dg_vol'       => $d['vol'],
                'dg_fullname'  => $d['dg_name'] . ' (' . $d['mg'] . ' mg / ' . $d['vol'] . ' mL)',
            ];

            if ($exists) {
                DB::table('medcyto')->where('dg_code', $d['dg_code'])->update($payload);
            } else {
                DB::table('medcyto')->insert(array_merge([
                    'dg_code'       => $d['dg_code'],
                    'dg_price'      => 0,
                    'dg_saleprc'    => 0,
                    'dg_recon'      => '',
                    'dg_precaution' => '',
                    'dg_exprecon'   => 24,
                    'dg_expdilute'  => 24,
                    'dg_time'       => 'ชั่วโมง',
                ], $payload));
            }
        }
    }
}
