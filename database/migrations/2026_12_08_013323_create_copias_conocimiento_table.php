<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('copias_conocimiento', function (Blueprint $table) {
            $table->id();
            $table->string('folio')->unique();
            $table->string('procedencia');
            $table->string('recepcion_por');
            $table->date('fecha');
            $table->string('dependencia');
            $table->string('remitente');
            $table->string('cargo');
            $table->string('numero_oficio')->nullable();
            $table->string('asunto');
            $table->string('codigo_vivienda')->nullable();
            $table->text('resumen')->nullable();
            $table->string('original_name');
            $table->string('path');
            $table->string('sha256', 64)->index();
            $table->unsignedBigInteger('size');
            $table->string('mime_type');
            $table->foreignId('user_id')->constrained();
            $table->timestamps();
            $table->index('fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('copias_conocimiento');
    }
};
