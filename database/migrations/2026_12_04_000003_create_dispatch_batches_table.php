<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dispatch_batches')) {
            Schema::create('dispatch_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_no', 30)->unique();
                $table->date('dispatch_date')->index();
                $table->integer('patients_count')->default(0);
                $table->integer('bags_count')->default(0);
                $table->string('dispatched_by', 150);
                $table->string('runner_name', 150)->nullable();
                $table->string('note', 255)->nullable();
                $table->timestamp('dispatched_at')->useCurrent();
                $table->timestamps();
            });
        }

        Schema::table('onc_dayrecord', function (Blueprint $table) {
            if (!Schema::hasColumn('onc_dayrecord', 'or_dispatch_batch')) {
                $table->string('or_dispatch_batch', 30)->nullable()->index()->after('or_dispatch');
            }
        });
    }

    public function down(): void
    {
        Schema::table('onc_dayrecord', function (Blueprint $table) {
            if (Schema::hasColumn('onc_dayrecord', 'or_dispatch_batch')) {
                $table->dropColumn('or_dispatch_batch');
            }
        });
        Schema::dropIfExists('dispatch_batches');
    }
};
