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
        Schema::create('procedencias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::table('procedencias')->insert([
            ['nombre' => 'Ciudad de México', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'Estado de México', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
            ['nombre' => 'Foránea', 'activo' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procedencias');
    }
};
