<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Evidencia inmutable de la firma electrónica de un volante. La unicidad
     * por movimiento impide la doble firma incluso a nivel de base de datos.
     */
    public function up(): void
    {
        Schema::create('firmas_electronicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('firmante_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('titular_id')->nullable()->constrained('titulares')->nullOnDelete();
            $table->foreignId('certificado_id')->nullable()->constrained('certificados')->nullOnDelete();
            $table->string('serial', 64);
            $table->string('algoritmo', 20)->default('SHA-256');
            $table->string('hash_volante', 64)->index();
            $table->longText('payload');
            $table->text('firma_digital');
            $table->timestamp('fecha_firma');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['firmante_user_id', 'fecha_firma']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firmas_electronicas');
    }
};
