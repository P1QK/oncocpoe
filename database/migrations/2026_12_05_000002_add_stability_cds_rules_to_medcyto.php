<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medcyto', function (Blueprint $table) {
            if (!Schema::hasColumn('medcyto', 'dg_forbidden_sol')) {
                $table->string('dg_forbidden_sol', 100)->nullable()->after('dg_expdilute');
            }
            if (!Schema::hasColumn('medcyto', 'dg_rec_sol')) {
                $table->string('dg_rec_sol', 20)->nullable()->after('dg_forbidden_sol');
            }
            if (!Schema::hasColumn('medcyto', 'dg_min_conc')) {
                $table->decimal('dg_min_conc', 8, 3)->nullable()->after('dg_rec_sol');
            }
            if (!Schema::hasColumn('medcyto', 'dg_max_conc')) {
                $table->decimal('dg_max_conc', 8, 3)->nullable()->after('dg_min_conc');
            }
            if (!Schema::hasColumn('medcyto', 'dg_stability_note')) {
                $table->string('dg_stability_note', 255)->nullable()->after('dg_max_conc');
            }
        });

        // Seed เกณฑ์ความเข้ากันได้ของสารน้ำและความเข้มข้นคงตัวมาตรฐาน (ผูกตาม dg_base_code ครอบคลุมทุกกองทุน)
        $rulesByBase = [
            'OXAL' => [
                'dg_forbidden_sol'  => 'NSS,D5S,D5N2',
                'dg_rec_sol'        => 'D5W',
                'dg_min_conc'       => 0.200,
                'dg_max_conc'       => 0.700,
                'dg_stability_note' => 'ห้ามผสมในสารน้ำที่มี Chloride (NSS/D5S/D5N2) เด็ดขาด เนื่องจากเกิดการสลายตัว/ตกตะกอน — ใช้ 5% D/W 250–500 mL เท่านั้น',
            ],
            'CISPL' => [
                'dg_forbidden_sol'  => 'D5W,SWI',
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => null,
                'dg_max_conc'       => 1.000,
                'dg_stability_note' => 'ต้องผสมในสารน้ำที่มี NaCl (เช่น 0.9% NSS) เพื่อรักษาความคงตัวของ Platinum complex ห้ามใช้ D5W เดี่ยว',
            ],
            'TRAST' => [
                'dg_forbidden_sol'  => 'D5W,D5S,D5N2',
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 0.400,
                'dg_max_conc'       => 4.000,
                'dg_stability_note' => 'ห้ามผสมใน Dextrose (5% D/W) เด็ดขาด เนื่องจากทำให้โปรตีนตกตะกอน — ใช้ 0.9% NSS 250 mL เท่านั้น',
            ],
            'BEVA' => [
                'dg_forbidden_sol'  => 'D5W,D5S,D5N2',
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 1.400,
                'dg_max_conc'       => 16.500,
                'dg_stability_note' => 'ห้ามผสมใน Dextrose (5% D/W) เด็ดขาด — ใช้ 0.9% NSS 100 mL เท่านั้น',
            ],
            'LDOXO' => [
                'dg_forbidden_sol'  => 'NSS,D5S,D5N2',
                'dg_rec_sol'        => 'D5W',
                'dg_min_conc'       => null,
                'dg_max_conc'       => 2.000,
                'dg_stability_note' => 'Liposomal Doxorubicin ต้องเจือจางใน 5% D/W เท่านั้น ห้ามใช้ NSS และห้ามใช้ In-line filter',
            ],
            'PEME' => [
                'dg_forbidden_sol'  => 'D5W,D5S,D5N2',
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => null,
                'dg_max_conc'       => 25.000,
                'dg_stability_note' => 'Pemetrexed เข้ากันได้กับ 0.9% NSS 100 mL เท่านั้น ห้ามใช้สารน้ำที่มีแคลเซียมหรือ D5W',
            ],
            'CETUX' => [
                'dg_forbidden_sol'  => 'D5W,D5S,D5N2',
                'dg_rec_sol'        => 'NONE',
                'dg_min_conc'       => null,
                'dg_max_conc'       => null,
                'dg_stability_note' => 'Cetuximab ให้แบบ Undiluted หรือ Flush ด้วย 0.9% NSS เท่านั้น ห้ามผสม D5W',
            ],
            'ETOP' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => null,
                'dg_max_conc'       => 0.400,
                'dg_stability_note' => 'ห้ามให้ความเข้มข้นหลังเจือจางเกิน 0.40 mg/mL เด็ดขาด เสี่ยงตกตะกอนในถุงสารน้ำ',
            ],
            'PACLI' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 0.300,
                'dg_max_conc'       => 1.200,
                'dg_stability_note' => 'ความเข้มข้นคงตัว 0.30–1.20 mg/mL (ใช้ขวด/ถุง Non-PVC และ In-line filter 0.22 micron)',
            ],
            'DOCE' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 0.300,
                'dg_max_conc'       => 0.740,
                'dg_stability_note' => 'ความเข้มข้นคงตัว 0.30–0.74 mg/mL (หากขนาดยาสูงกว่า 185 mg ควรใช้สารน้ำ 500 mL)',
            ],
            'CARBO' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'D5W',
                'dg_min_conc'       => 0.500,
                'dg_max_conc'       => null,
                'dg_stability_note' => 'ห้ามเจือจางต่ำกว่า 0.50 mg/mL (แนะนำ 5% D/W 250 mL เพื่อความคงตัวสูงสุด)',
            ],
            'RTXM' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 1.000,
                'dg_max_conc'       => 4.000,
                'dg_stability_note' => 'ความเข้มข้นหลังเจือจางต้องอยู่ในช่วง 1.00–4.00 mg/mL ใน 0.9% NSS หรือ 5% D/W',
            ],
            'IRIN' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'D5W',
                'dg_min_conc'       => 0.120,
                'dg_max_conc'       => 2.800,
                'dg_stability_note' => 'ความเข้มข้นคงตัว 0.12–2.80 mg/mL (แนะนำ 5% D/W 250–500 mL)',
            ],
            'GEMCI' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 0.100,
                'dg_max_conc'       => 40.000,
                'dg_stability_note' => 'ความเข้มข้นสูงสุดไม่เกิน 40 mg/mL (มาตรฐาน 0.9% NSS 100–250 mL)',
            ],
            'AFLIB' => [
                'dg_forbidden_sol'  => null,
                'dg_rec_sol'        => 'NSS',
                'dg_min_conc'       => 0.600,
                'dg_max_conc'       => 8.000,
                'dg_stability_note' => 'ความเข้มข้นคงตัว 0.60–8.00 mg/mL ใน 0.9% NSS หรือ 5% D/W',
            ],
        ];

        foreach ($rulesByBase as $baseCode => $rule) {
            DB::table('medcyto')
                ->where(function ($q) use ($baseCode) {
                    $q->where('dg_base_code', $baseCode)
                      ->orWhere('dg_code', $baseCode);
                })
                ->update($rule);
        }
    }

    public function down(): void
    {
        Schema::table('medcyto', function (Blueprint $table) {
            $cols = array_filter(
                ['dg_forbidden_sol', 'dg_rec_sol', 'dg_min_conc', 'dg_max_conc', 'dg_stability_note'],
                fn ($c) => Schema::hasColumn('medcyto', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
