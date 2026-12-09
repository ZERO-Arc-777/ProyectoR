<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RespaldoController
{
    private const TABLAS_SOLO_ESTRUCTURA = [
        'sessions',
        'cache',
        'cache_locks',
    ];

    public const CLAVE_ULTIMO_RESPALDO = 'ultimo_respaldo_bd';

    public function descargar(): StreamedResponse
    {
        $this->registrarUltimoRespaldo();

        $conexion = DB::connection();
        $pdo = $conexion->getPdo();
        $nombreBd = (string) $conexion->getDatabaseName();
        $fecha = now()->format('Y-m-d_His');
        $nombreArchivo = "respaldo_sgae_{$fecha}.sql";
        $generadoPor = Auth::user()->correo ?? 'Administrador';

        return response()->streamDownload(function () use ($pdo, $nombreBd, $generadoPor): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            echo "-- ============================================================================\n";
            echo "-- RESPALDO DE BASE DE DATOS - SGAE PREPA 5\n";
            echo "-- Base de datos : {$nombreBd}\n";
            echo '-- Fecha         : ' . now()->format('Y-m-d H:i:s') . "\n";
            echo "-- Generado por  : {$generadoPor}\n";
            echo "-- Alcance       : Estructura completa; datos escolares (sin filas de sessions/cache)\n";
            echo "-- ============================================================================\n\n";

            echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
            echo "SET time_zone = \"+00:00\";\n";
            echo "SET NAMES utf8mb4;\n";
            echo "SET FOREIGN_KEY_CHECKS = 0;\n";
            echo "START TRANSACTION;\n\n";

            $stmtTablas = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tablas = $stmtTablas ? $stmtTablas->fetchAll(PDO::FETCH_COLUMN, 0) : [];

            foreach ($tablas as $tabla) {
                $tabla = (string) $tabla;
                $tablaEscapada = str_replace('`', '``', $tabla);

                echo "-- ----------------------------------------------------------------------------\n";
                echo "-- Estructura de la tabla `{$tablaEscapada}`\n";
                echo "-- ----------------------------------------------------------------------------\n\n";
                echo "DROP TABLE IF EXISTS `{$tablaEscapada}`;\n";

                $stmtCreate = $pdo->query("SHOW CREATE TABLE `{$tablaEscapada}`");
                $filaCreate = $stmtCreate ? $stmtCreate->fetch(PDO::FETCH_NUM) : null;
                if ($stmtCreate) {
                    $stmtCreate->closeCursor();
                }

                if (!empty($filaCreate[1])) {
                    echo $filaCreate[1] . ";\n\n";
                }

                if (in_array(strtolower($tabla), self::TABLAS_SOLO_ESTRUCTURA, true)) {
                    echo "-- Registros omitidos intencionalmente (tabla volátil de sesiones/caché).\n\n";
                    continue;
                }

                $stmtDatos = $pdo->query("SELECT * FROM `{$tablaEscapada}`");
                if (!$stmtDatos) {
                    continue;
                }

                $lote = [];
                $columnasSql = null;
                $filasExportadas = 0;

                while ($fila = $stmtDatos->fetch(PDO::FETCH_ASSOC)) {
                    if ($columnasSql === null) {
                        $columnas = array_map(
                            static fn (string $col): string => '`' . str_replace('`', '``', $col) . '`',
                            array_keys($fila)
                        );
                        $columnasSql = implode(', ', $columnas);
                    }

                    $valores = array_map(static function ($valor) use ($pdo): string {
                        if ($valor === null) {
                            return 'NULL';
                        }
                        if (is_int($valor)) {
                            return (string) $valor;
                        }
                        if (is_bool($valor)) {
                            return $valor ? '1' : '0';
                        }

                        return $pdo->quote((string) $valor);
                    }, array_values($fila));

                    $lote[] = '(' . implode(', ', $valores) . ')';
                    $filasExportadas++;

                    if (count($lote) >= 100) {
                        echo "INSERT INTO `{$tablaEscapada}` ({$columnasSql}) VALUES\n"
                            . implode(",\n", $lote) . ";\n";
                        $lote = [];
                    }
                }

                if (!empty($lote)) {
                    echo "INSERT INTO `{$tablaEscapada}` ({$columnasSql}) VALUES\n"
                        . implode(",\n", $lote) . ";\n";
                }

                $stmtDatos->closeCursor();

                if ($filasExportadas > 0) {
                    echo "\n";
                }

                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }

            echo "COMMIT;\n";
            echo "SET FOREIGN_KEY_CHECKS = 1;\n";
        }, $nombreArchivo, [
            'Content-Type'  => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'        => 'no-cache',
        ]);
    }

    private function registrarUltimoRespaldo(): void
    {
        $ahora = now();
        $existe = DB::table('configuraciones')
            ->where('clave', self::CLAVE_ULTIMO_RESPALDO)
            ->exists();

        if ($existe) {
            DB::table('configuraciones')
                ->where('clave', self::CLAVE_ULTIMO_RESPALDO)
                ->update([
                    'valor'      => $ahora->toDateTimeString(),
                    'updated_at' => $ahora,
                ]);
        } else {
            DB::table('configuraciones')->insert([
                'clave'      => self::CLAVE_ULTIMO_RESPALDO,
                'valor'      => $ahora->toDateTimeString(),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
}
