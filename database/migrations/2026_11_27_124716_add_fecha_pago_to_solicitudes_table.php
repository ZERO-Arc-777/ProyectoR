<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            if (!Schema::hasColumn('solicitudes', 'fecha_pago')) {
                $table->timestamp('fecha_pago')->nullable()->after('total_pagar');
            }
        });

        // Rellenar fecha_pago en solicitudes que ya estaban pagadas antes de esta migración
        DB::table('solicitudes')
            ->where('estado', 'PAGADA')
            ->whereNull('fecha_pago')
            ->update([
                'fecha_pago' => DB::raw('COALESCE(updated_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            if (Schema::hasColumn('solicitudes', 'fecha_pago')) {
                $table->dropColumn('fecha_pago');
            }
        });
    }
};
