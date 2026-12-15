<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Certificados digitales emitidos por el administrador. El material
     * privado (PKCS#12) vive en storage privado; aquí solo se guardan los
     * metadatos públicos y la ruta del contenedor.
     */
    public function up(): void
    {
        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('serial', 64)->unique();
            $table->string('subject');
            $table->string('fingerprint', 95);
            $table->string('algoritmo', 20)->default('SHA-256');
            $table->text('certificado_pem');
            $table->string('path');
            $table->timestamp('valido_desde');
            $table->timestamp('valido_hasta');
            $table->timestamp('activado_at')->nullable();
            $table->timestamp('revocado_at')->nullable();
            $table->foreignId('emitido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'revocado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificados');
    }
};
