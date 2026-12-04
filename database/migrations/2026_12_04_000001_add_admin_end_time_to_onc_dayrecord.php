<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('onc_dayrecord', function (Blueprint $table) {
            if (!Schema::hasColumn('onc_dayrecord', 'or_admin_end_at')) {
                $table->timestamp('or_admin_end_at')->nullable()->after('or_administered_at');
            }
            if (!Schema::hasColumn('onc_dayrecord', 'or_admin_note')) {
                $table->string('or_admin_note', 255)->nullable()->after('or_administered_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('onc_dayrecord', function (Blueprint $table) {
            $cols = array_filter(
                ['or_admin_end_at', 'or_admin_note'],
                fn ($c) => Schema::hasColumn('onc_dayrecord', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
