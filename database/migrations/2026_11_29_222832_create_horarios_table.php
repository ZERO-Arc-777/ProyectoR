<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horarios', function (Blueprint $table) {
            $table->id('id_horario');
            $table->unsignedBigInteger('id_asignacion');
            $table->unsignedTinyInteger('dia_semana'); // 1=Lunes ... 5=Viernes
            $table->unsignedTinyInteger('bloque');     // 1..8 según bloques predefinidos
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('aula', 30)->nullable();
            $table->timestamps();

            $table->foreign('id_asignacion')
                ->references('id_asignacion')
                ->on('asignaciones_academicas')
                ->onDelete('cascade');

            // Evita duplicar la misma asignación en el mismo día y bloque
            $table->unique(['id_asignacion', 'dia_semana', 'bloque'], 'horarios_asig_dia_bloque_unique');
            $table->index(['dia_semana', 'bloque'], 'horarios_dia_bloque_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios');
    }
};
