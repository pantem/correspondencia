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
        Schema::table('documents', function (Blueprint $table) {
            $table->string('tipo_correspondencia')->nullable()->change();
            $table->string('prioridad')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('documents')->whereNull('tipo_correspondencia')->update(['tipo_correspondencia' => 'otro']);
        DB::table('documents')->whereNull('prioridad')->update(['prioridad' => 'normal']);

        Schema::table('documents', function (Blueprint $table) {
            $table->string('tipo_correspondencia')->nullable(false)->change();
            $table->string('prioridad')->nullable(false)->default('normal')->change();
        });
    }
};
