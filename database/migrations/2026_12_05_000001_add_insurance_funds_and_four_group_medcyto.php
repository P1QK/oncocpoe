<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ตารางกองทุนหลัก 4 กลุ่ม (กรมบัญชีกลาง / สปสช. / ประกันสังคม / ชำระเงินเอง)
        if (!Schema::hasTable('insurance_funds')) {
            Schema::create('insurance_funds', function (Blueprint $table) {
                $table->string('fund_code', 10)->primary();
                $table->string('fund_name', 120);
                $table->string('fund_short', 40);
                $table->string('drug_prefix', 10)->default('');
                $table->string('name_prefix', 15)->default('');
                $table->string('badge_color', 30)->default('primary');
                $table->string('description', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }

        // 2. ตารางสิทธิการรักษาผู้ป่วย (รองรับ HOSxP pttype ในอนาคต)
        if (!Schema::hasTable('patient_rights')) {
            Schema::create('patient_rights', function (Blueprint $table) {
                $table->id();
                $table->string('right_code', 20)->unique();
                $table->string('right_name', 150);
                $table->string('fund_code', 10)->index();
                $table->string('hosxp_pttype', 10)->nullable()->index();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }

        // 3. ขยายขนาดคอลัมน์รหัสยา (varchar(8) -> varchar(20)) เพื่อรองรับ Prefix UC-, SSO-, ฿฿-
        DB::statement("ALTER TABLE medcyto MODIFY dg_code VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
        DB::statement("ALTER TABLE medcyto MODIFY dg_name VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");
        DB::statement("ALTER TABLE order_d MODIFY or_medcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");
        DB::statement("ALTER TABLE onc_dayrecord MODIFY or_medcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");
        if (Schema::hasColumn('reg_d', 'rd_medcode')) {
            DB::statement("ALTER TABLE reg_d MODIFY rd_medcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");
        }

        // 4. เพิ่มคอลัมน์กลุ่มกองทุน & HOSxP icode ใน medcyto
        Schema::table('medcyto', function (Blueprint $table) {
            if (!Schema::hasColumn('medcyto', 'dg_base_code')) {
                $table->string('dg_base_code', 20)->nullable()->after('dg_code')->index();
            }
            if (!Schema::hasColumn('medcyto', 'dg_fund_code')) {
                $table->string('dg_fund_code', 10)->default('CSMBS')->after('dg_base_code')->index();
            }
            if (!Schema::hasColumn('medcyto', 'dg_hosxp_icode')) {
                $table->string('dg_hosxp_icode', 20)->nullable()->after('dg_fund_code');
            }
            if (!Schema::hasColumn('medcyto', 'dg_is_active')) {
                $table->boolean('dg_is_active')->default(true)->after('dg_hosxp_icode');
            }
        });

        // 5. เพิ่มคอลัมน์สิทธิการรักษาและสถานะการปรับรหัสยาตามสิทธิใน order_h
        Schema::table('order_h', function (Blueprint $table) {
            if (!Schema::hasColumn('order_h', 'or_right_code')) {
                $table->string('or_right_code', 20)->nullable()->after('or_ward');
            }
            if (!Schema::hasColumn('order_h', 'or_right_name')) {
                $table->string('or_right_name', 150)->nullable()->after('or_right_code');
            }
            if (!Schema::hasColumn('order_h', 'or_fund_code')) {
                $table->string('or_fund_code', 10)->nullable()->after('or_right_name')->index();
            }
            if (!Schema::hasColumn('order_h', 'or_fund_mapped')) {
                $table->boolean('or_fund_mapped')->default(false)->after('or_fund_code');
            }
            if (!Schema::hasColumn('order_h', 'or_fund_mapped_by')) {
                $table->string('or_fund_mapped_by', 100)->nullable()->after('or_fund_mapped');
            }
            if (!Schema::hasColumn('order_h', 'or_fund_mapped_at')) {
                $table->dateTime('or_fund_mapped_at')->nullable()->after('or_fund_mapped_by');
            }
        });

        // 6. Seed กองทุนหลัก 4 กลุ่ม
        $funds = [
            [
                'fund_code'   => 'CSMBS',
                'fund_name'   => 'กรมบัญชีกลาง (ข้าราชการ / เบิกได้ ED)',
                'fund_short'  => 'กรมบัญชีกลาง',
                'drug_prefix' => '',
                'name_prefix' => '',
                'badge_color' => 'primary',
                'description' => 'ยาเบิกได้สำหรับข้าราชการ / ED ไม่ต้องมีสัญลักษณ์นำหน้า',
                'sort_order'  => 1,
                'is_active'   => true,
            ],
            [
                'fund_code'   => 'UCS',
                'fund_name'   => 'สำนักงานประกันสุขภาพแห่งชาติ (สปสช. / UC)',
                'fund_short'  => 'สปสช. (UC)',
                'drug_prefix' => 'UC-',
                'name_prefix' => 'UC - ',
                'badge_color' => 'success',
                'description' => 'ยาสำหรับกองทุน สปสช. นำหน้าด้วย UC-',
                'sort_order'  => 2,
                'is_active'   => true,
            ],
            [
                'fund_code'   => 'SSS',
                'fund_name'   => 'สำนักงานประกันสังคม (ปกส. / SSO)',
                'fund_short'  => 'ประกันสังคม (SSO)',
                'drug_prefix' => 'SSO-',
                'name_prefix' => 'SSO - ',
                'badge_color' => 'purple',
                'description' => 'ยาสำหรับกองทุนประกันสังคม นำหน้าด้วย SSO-',
                'sort_order'  => 3,
                'is_active'   => true,
            ],
            [
                'fund_code'   => 'SELF',
                'fund_name'   => 'ชำระเงินเอง / ยาที่สิทธิไม่ครอบคลุม (฿฿)',
                'fund_short'  => 'ชำระเงินเอง (฿฿)',
                'drug_prefix' => '฿฿-',
                'name_prefix' => '฿฿ - ',
                'badge_color' => 'warning',
                'description' => 'ยาที่ผู้ป่วยชำระเงินเอง (สำหรับ สปสช./ปกส. ที่สิทธิไม่ครอบคลุม หรือจ่ายเอง) นำหน้าด้วย ฿฿-',
                'sort_order'  => 4,
                'is_active'   => true,
            ],
        ];
        foreach ($funds as $f) {
            DB::table('insurance_funds')->updateOrInsert(['fund_code' => $f['fund_code']], $f);
        }

        // 7. Seed สิทธิการรักษาเริ่มต้น (รองรับรหัส pttype ของ HOSxP)
        $rights = [
            ['right_code' => 'CSMBS_DIRECT', 'right_name' => 'ข้าราชการ/เบิกจ่ายตรง กรมบัญชีกลาง (OCPA)', 'fund_code' => 'CSMBS', 'hosxp_pttype' => '10', 'sort_order' => 1, 'is_active' => true],
            ['right_code' => 'CSMBS_LOCAL',  'right_name' => 'ข้าราชการ อปท. / รัฐวิสาหกิจ (เบิกตรง)',    'fund_code' => 'CSMBS', 'hosxp_pttype' => '11', 'sort_order' => 2, 'is_active' => true],
            ['right_code' => 'UCS_GOLD',     'right_name' => 'หลักประกันสุขภาพแห่งชาติ (บัตรทอง สปสช.)',   'fund_code' => 'UCS',   'hosxp_pttype' => '89', 'sort_order' => 3, 'is_active' => true],
            ['right_code' => 'UCS_CA',       'right_name' => 'สปสช. มะเร็งรักษาทุกที่ (Cancer Anywhere)',   'fund_code' => 'UCS',   'hosxp_pttype' => '88', 'sort_order' => 4, 'is_active' => true],
            ['right_code' => 'SSS_MAIN',     'right_name' => 'ประกันสังคม (สำนักงานประกันสังคม)',          'fund_code' => 'SSS',   'hosxp_pttype' => '30', 'sort_order' => 5, 'is_active' => true],
            ['right_code' => 'SELF_PAY',     'right_name' => 'ชำระเงินเอง / ประกันเอกชน / สิทธิอื่นๆ',     'fund_code' => 'SELF',  'hosxp_pttype' => '01', 'sort_order' => 6, 'is_active' => true],
        ];
        foreach ($rights as $r) {
            DB::table('patient_rights')->updateOrInsert(['right_code' => $r['right_code']], $r);
        }

        // 8. Backfill ยาเดิม 34 ชนิดเป็นกลุ่ม CSMBS (ไม่มีนำหน้า) และสร้างรหัสอีก 3 กลุ่ม (UC-, SSO-, ฿฿-) อัตโนมัติ
        $baseMeds = DB::table('medcyto')
            ->whereNull('dg_base_code')
            ->get();

        $extraFunds = [
            ['fund_code' => 'UCS',  'drug_prefix' => 'UC-',  'name_prefix' => 'UC - '],
            ['fund_code' => 'SSS',  'drug_prefix' => 'SSO-', 'name_prefix' => 'SSO - '],
            ['fund_code' => 'SELF', 'drug_prefix' => '฿฿-',  'name_prefix' => '฿฿ - '],
        ];

        foreach ($baseMeds as $m) {
            // ข้ามหากเป็นรหัสที่มี prefix อยู่แล้ว
            if (str_starts_with($m->dg_code, 'UC-') || str_starts_with($m->dg_code, 'SSO-') || str_starts_with($m->dg_code, '฿฿-')) {
                continue;
            }

            // อัปเดตตัวฐานเป็นกลุ่ม CSMBS (กรมบัญชีกลาง / ED)
            DB::table('medcyto')
                ->where('dg_code', $m->dg_code)
                ->update([
                    'dg_base_code' => $m->dg_code,
                    'dg_fund_code' => 'CSMBS',
                    'dg_is_active' => true,
                ]);

            // สร้างรหัสอีก 3 กลุ่มกองทุน
            foreach ($extraFunds as $ef) {
                $newCode = $ef['drug_prefix'] . $m->dg_code;
                $exists = DB::table('medcyto')->where('dg_code', $newCode)->exists();
                if (!$exists) {
                    DB::table('medcyto')->insert([
                        'dg_code'       => $newCode,
                        'dg_base_code'  => $m->dg_code,
                        'dg_fund_code'  => $ef['fund_code'],
                        'dg_hosxp_icode'=> null,
                        'dg_is_active'  => true,
                        'dg_name'       => mb_substr($ef['name_prefix'] . ($m->dg_name ?? $m->dg_code), 0, 100),
                        'dg_brand'      => $m->dg_brand,
                        'dg_price'      => $m->dg_price,
                        'dg_saleprc'    => $m->dg_saleprc,
                        'dg_conc'       => $m->dg_conc,
                        'dg_vol'        => $m->dg_vol,
                        'dg_recon'      => $m->dg_recon,
                        'dg_precaution' => $m->dg_precaution,
                        'dg_exprecon'   => $m->dg_exprecon,
                        'dg_expdilute'  => $m->dg_expdilute,
                        'dg_time'       => $m->dg_time,
                        'dg_fullname'   => $m->dg_fullname,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // ลบเฉพาะรหัสยาที่ถูกสร้างเพิ่ม (UC-, SSO-, ฿฿-)
        DB::table('medcyto')
            ->whereIn('dg_fund_code', ['UCS', 'SSS', 'SELF'])
            ->delete();

        Schema::table('order_h', function (Blueprint $table) {
            $cols = array_filter(
                ['or_right_code', 'or_right_name', 'or_fund_code', 'or_fund_mapped', 'or_fund_mapped_by', 'or_fund_mapped_at'],
                fn ($c) => Schema::hasColumn('order_h', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('medcyto', function (Blueprint $table) {
            $cols = array_filter(
                ['dg_base_code', 'dg_fund_code', 'dg_hosxp_icode', 'dg_is_active'],
                fn ($c) => Schema::hasColumn('medcyto', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('patient_rights');
        Schema::dropIfExists('insurance_funds');
    }
};
