<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aspirantes', function (Blueprint $table) {
            if (!Schema::hasColumn('aspirantes', 'folio')) {
                $table->string('folio', 30)->unique()->nullable()->after('id_aspirante');
            }
            if (!Schema::hasColumn('aspirantes', 'token_acceso')) {
                $table->string('token_acceso', 64)->unique()->nullable()->after('folio');
            }
            if (!Schema::hasColumn('aspirantes', 'periodo')) {
                $table->string('periodo', 50)->nullable()->after('token_acceso');
            }
            if (!Schema::hasColumn('aspirantes', 'fecha_nacimiento')) {
                $table->date('fecha_nacimiento')->nullable()->after('curp');
            }
            if (!Schema::hasColumn('aspirantes', 'edad_registro')) {
                $table->unsignedTinyInteger('edad_registro')->nullable()->after('fecha_nacimiento');
            }
            if (!Schema::hasColumn('aspirantes', 'alerta_mayor_20')) {
                $table->boolean('alerta_mayor_20')->default(false)->after('edad_registro');
            }
            if (!Schema::hasColumn('aspirantes', 'alerta_revisada')) {
                $table->boolean('alerta_revisada')->default(false)->after('alerta_mayor_20');
            }
            if (!Schema::hasColumn('aspirantes', 'domicilio')) {
                $table->string('domicilio', 255)->nullable()->after('telefono');
            }
            if (!Schema::hasColumn('aspirantes', 'tipo_ingreso')) {
                $table->enum('tipo_ingreso', ['NUEVO_INGRESO', 'TRASLADO'])
                    ->default('NUEVO_INGRESO')
                    ->after('domicilio');
            }
            if (!Schema::hasColumn('aspirantes', 'semestre_aspirado')) {
                $table->unsignedTinyInteger('semestre_aspirado')
                    ->default(1)
                    ->after('tipo_ingreso');
            }
            if (!Schema::hasColumn('aspirantes', 'tutor_nombre')) {
                $table->string('tutor_nombre', 150)->nullable()->after('semestre_aspirado');
            }
            if (!Schema::hasColumn('aspirantes', 'tutor_telefono')) {
                $table->string('tutor_telefono', 20)->nullable()->after('tutor_nombre');
            }
            if (!Schema::hasColumn('aspirantes', 'tutor_parentesco')) {
                $table->string('tutor_parentesco', 60)->nullable()->after('tutor_telefono');
            }
            if (!Schema::hasColumn('aspirantes', 'estado')) {
                $table->enum('estado', [
                    'ESPERANDO_PAGO',
                    'COMPROBANTE_SUBIDO',
                    'COMPROBANTE_RECHAZADO',
                    'INSCRITO',
                    'DESCARTADO',
                ])->default('ESPERANDO_PAGO')->after('fecha_registro');
            }
            if (!Schema::hasColumn('aspirantes', 'metodo_pago')) {
                $table->enum('metodo_pago', ['COMPROBANTE', 'PRESENCIAL'])
                    ->nullable()
                    ->after('estado');
            }
            if (!Schema::hasColumn('aspirantes', 'comprobante_ruta')) {
                $table->string('comprobante_ruta', 255)->nullable()->after('metodo_pago');
            }
            if (!Schema::hasColumn('aspirantes', 'observacion_admin')) {
                $table->text('observacion_admin')->nullable()->after('comprobante_ruta');
            }
            if (!Schema::hasColumn('aspirantes', 'id_alumno')) {
                $table->unsignedBigInteger('id_alumno')->nullable()->after('observacion_admin');
                $table->foreign('id_alumno', 'aspirantes_id_alumno_foreign')
                    ->references('id_alumno')
                    ->on('alumnos')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('aspirantes', 'created_at')) {
                $table->timestamps();
            }
        });

        // Reemplazar índice único global de CURP por unicidad (curp, periodo)
        $indiceCurpGlobal = DB::select("SHOW INDEX FROM aspirantes WHERE Key_name = 'aspirantes_curp_unique'");
        if (!empty($indiceCurpGlobal)) {
            Schema::table('aspirantes', function (Blueprint $table) {
                $table->dropUnique('aspirantes_curp_unique');
            });
        }

        $indiceCurpPeriodo = DB::select("SHOW INDEX FROM aspirantes WHERE Key_name = 'aspirantes_curp_periodo_unique'");
        if (empty($indiceCurpPeriodo)) {
            Schema::table('aspirantes', function (Blueprint $table) {
                $table->unique(['curp', 'periodo'], 'aspirantes_curp_periodo_unique');
            });
        }

        // Clave de configuración para abrir/cerrar convocatoria de aspirantes
        $existeConvocatoria = DB::table('configuraciones')
            ->where('clave', 'convocatoria_aspirantes')
            ->exists();

        if (!$existeConvocatoria) {
            DB::table('configuraciones')->insert([
                'clave'      => 'convocatoria_aspirantes',
                'valor'      => 'ABIERTA',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('configuraciones')
            ->where('clave', 'convocatoria_aspirantes')
            ->delete();

        $indiceCurpPeriodo = DB::select("SHOW INDEX FROM aspirantes WHERE Key_name = 'aspirantes_curp_periodo_unique'");
        if (!empty($indiceCurpPeriodo)) {
            Schema::table('aspirantes', function (Blueprint $table) {
                $table->dropUnique('aspirantes_curp_periodo_unique');
            });
        }

        $indiceCurpGlobal = DB::select("SHOW INDEX FROM aspirantes WHERE Key_name = 'aspirantes_curp_unique'");
        if (empty($indiceCurpGlobal)) {
            Schema::table('aspirantes', function (Blueprint $table) {
                $table->unique('curp', 'aspirantes_curp_unique');
            });
        }

        Schema::table('aspirantes', function (Blueprint $table) {
            if (Schema::hasColumn('aspirantes', 'id_alumno')) {
                $table->dropForeign('aspirantes_id_alumno_foreign');
                $table->dropColumn('id_alumno');
            }

            $columnas = [
                'folio',
                'token_acceso',
                'periodo',
                'fecha_nacimiento',
                'edad_registro',
                'alerta_mayor_20',
                'alerta_revisada',
                'domicilio',
                'tipo_ingreso',
                'semestre_aspirado',
                'tutor_nombre',
                'tutor_telefono',
                'tutor_parentesco',
                'estado',
                'metodo_pago',
                'comprobante_ruta',
                'observacion_admin',
                'created_at',
                'updated_at',
            ];

            foreach ($columnas as $col) {
                if (Schema::hasColumn('aspirantes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
