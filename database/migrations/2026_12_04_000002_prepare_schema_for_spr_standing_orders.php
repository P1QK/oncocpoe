<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ขยายความยาวชื่อสูตร Regimen และเพิ่มคอลัมน์ระบุ OPD / IPD
        DB::statement("ALTER TABLE reg_h MODIFY COLUMN rh_code VARCHAR(80) NULL");
        DB::statement("ALTER TABLE order_h MODIFY COLUMN or_reg_code VARCHAR(80) NULL");

        Schema::table('reg_h', function (Blueprint $table) {
            if (!Schema::hasColumn('reg_h', 'rh_setting')) {
                $table->string('rh_setting', 10)->default('OPD')->after('rh_code');
            }
        });

        // 2. เพิ่มข้อมูลอ้างอิงพื้นฐานที่จำเป็นสำหรับ Standing Order (mg/kg, PO, Timing, D5N/2)
        DB::table('units')->updateOrInsert(['un_code' => '07'], ['un_unit' => 'mg/kg']);
        DB::table('routes')->updateOrInsert(['rt_code' => '06'], ['rt_name' => 'PO (รับประทาน)']);
        DB::table('solutions')->updateOrInsert(['so_code' => 'D5N2'], ['so_name' => '5% Dextrose in 1/2 NSS (D5N/2)']);

        $extraTimings = [
            ['tm_code' => '10', 'tm_time' => 'in 10 mins'],
            ['tm_code' => '11', 'tm_time' => 'in 90 mins'],
            ['tm_code' => '12', 'tm_time' => 'in 46 hrs (Continuous)'],
            ['tm_code' => '13', 'tm_time' => 'PO (รับประทาน)'],
            ['tm_code' => '14', 'tm_time' => 'in 6 hrs'],
            ['tm_code' => '15', 'tm_time' => 'in 8 hrs'],
        ];
        foreach ($extraTimings as $tm) {
            DB::table('timing')->updateOrInsert(['tm_code' => $tm['tm_code']], ['tm_time' => $tm['tm_time']]);
        }
    }

    public function down(): void
    {
        Schema::table('reg_h', function (Blueprint $table) {
            if (Schema::hasColumn('reg_h', 'rh_setting')) {
                $table->dropColumn('rh_setting');
            }
        });
    }
};
