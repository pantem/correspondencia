<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_correspondencia', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::table('tipos_correspondencia')->insert([
            ['nombre' => 'oficio', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'carta', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'memorando', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'solicitud', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'otro', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_correspondencia');
    }
};
