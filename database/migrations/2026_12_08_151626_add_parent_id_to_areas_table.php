<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('siglas');
            $table->index('parent_id');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('areas', function (Blueprint $table) {
                $table->foreign('parent_id')->references('id')->on('areas')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('areas', function (Blueprint $table) {
                $table->dropForeign(['parent_id']);
            });
        }

        Schema::table('areas', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
