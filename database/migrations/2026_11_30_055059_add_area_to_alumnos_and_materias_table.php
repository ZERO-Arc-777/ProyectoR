<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (!Schema::hasColumn('alumnos', 'area')) {
                $table->string('area', 30)
                    ->default('TRONCO_COMUN')
                    ->after('grupo');
            }
        });

        Schema::table('materias', function (Blueprint $table) {
            if (!Schema::hasColumn('materias', 'area')) {
                $table->string('area', 30)
                    ->default('TRONCO_COMUN')
                    ->after('semestre');
            }
        });

        // Rellenar alumnos existentes según semestre y grupo actual
        DB::table('alumnos')
            ->where('semestre', '<=', 4)
            ->update(['area' => 'TRONCO_COMUN']);

        DB::table('alumnos')
            ->where('semestre', '>=', 5)
            ->whereRaw('UPPER(grupo) = ?', ['A'])
            ->update(['area' => 'SOCIALES']);

        DB::table('alumnos')
            ->where('semestre', '>=', 5)
            ->whereRaw('UPPER(grupo) = ?', ['B'])
            ->update(['area' => 'FISICO_MATEMATICO']);

        // Rellenar materias existentes: 1°–4° Tronco Común, 5°–6° Ambas áreas por defecto
        DB::table('materias')
            ->where('semestre', '<=', 4)
            ->update(['area' => 'TRONCO_COMUN']);

        DB::table('materias')
            ->where('semestre', '>=', 5)
            ->update(['area' => 'AMBAS_AREAS']);
    }

    public function down(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            if (Schema::hasColumn('alumnos', 'area')) {
                $table->dropColumn('area');
            }
        });

        Schema::table('materias', function (Blueprint $table) {
            if (Schema::hasColumn('materias', 'area')) {
                $table->dropColumn('area');
            }
        });
    }
};
