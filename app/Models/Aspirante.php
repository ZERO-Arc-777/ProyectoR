<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Aspirante extends Model
{
    public const ESTADO_ESPERANDO_PAGO = 'ESPERANDO_PAGO';
    public const ESTADO_COMPROBANTE_SUBIDO = 'COMPROBANTE_SUBIDO';
    public const ESTADO_COMPROBANTE_RECHAZADO = 'COMPROBANTE_RECHAZADO';
    public const ESTADO_INSCRITO = 'INSCRITO';
    public const ESTADO_DESCARTADO = 'DESCARTADO';

    public const LIMITE_FICHAS_POR_PERIODO = 55;

    public const REGEX_CURP = '/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]$/';

    protected $table = 'aspirantes';
    protected $primaryKey = 'id_aspirante';

    protected $fillable = [
        'folio',
        'token_acceso',
        'periodo',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'curp',
        'fecha_nacimiento',
        'edad_registro',
        'alerta_mayor_20',
        'alerta_revisada',
        'correo',
        'telefono',
        'domicilio',
        'tipo_ingreso',
        'semestre_aspirado',
        'tutor_nombre',
        'tutor_telefono',
        'tutor_parentesco',
        'fecha_registro',
        'estado',
        'metodo_pago',
        'comprobante_ruta',
        'observacion_admin',
        'id_alumno',
    ];

    protected $casts = [
        'fecha_nacimiento'  => 'date',
        'fecha_registro'    => 'date',
        'edad_registro'     => 'integer',
        'semestre_aspirado' => 'integer',
        'alerta_mayor_20'   => 'boolean',
        'alerta_revisada'   => 'boolean',
    ];

    public function alumno()
    {
        return $this->belongsTo(Alumno::class, 'id_alumno', 'id_alumno');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->nombres,
            $this->apellido_paterno,
            $this->apellido_materno,
        ])));
    }

    public function getNombrePorApellidosAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->apellido_paterno,
            $this->apellido_materno,
            $this->nombres,
        ])));
    }

    /**
     * Cuenta las fichas activas emitidas en un periodo escolar (excluye descartadas).
     */
    public static function contarFichasEnPeriodo(string $periodo): int
    {
        return self::where('periodo', $periodo)
            ->where('estado', '!=', self::ESTADO_DESCARTADO)
            ->count();
    }

    /**
     * Extrae y valida la fecha de nacimiento desde una CURP mexicana.
     * Regla RENAPO: el carácter 17 (índice 16) es dígito (0-9) para 1900-1999 y letra (A-Z) para 2000-2099.
     */
    public static function extraerFechaNacimientoDesdeCurp(string $curp): ?Carbon
    {
        $curp = strtoupper(trim($curp));

        if (!preg_match(self::REGEX_CURP, $curp)) {
            return null;
        }

        $anioCorto = (int) substr($curp, 4, 2);
        $mes = (int) substr($curp, 6, 2);
        $dia = (int) substr($curp, 8, 2);
        $diferenciador = $curp[16];

        $siglo = ctype_digit($diferenciador) ? 1900 : 2000;
        $anio = $siglo + $anioCorto;

        if (!checkdate($mes, $dia, $anio)) {
            return null;
        }

        $fecha = Carbon::createFromDate($anio, $mes, $dia)->startOfDay();

        // No puede haber nacido en el futuro ni tener más de 100 años
        if ($fecha->isFuture() || $fecha->age > 100) {
            return null;
        }

        return $fecha;
    }

    /**
     * Determina si el aspirante supera los 20 años al momento del registro.
     */
    public static function superaVeinteAnios(Carbon $fechaNacimiento): bool
    {
        return $fechaNacimiento->age > 20;
    }

    /**
     * Genera un folio legible único del tipo ASP-2026-0001.
     */
    public static function generarFolio(): string
    {
        $anio = now()->year;
        $prefijo = "ASP-{$anio}-";

        $ultimoFolio = self::where('folio', 'LIKE', "{$prefijo}%")
            ->orderByDesc('id_aspirante')
            ->value('folio');

        $consecutivo = 1;
        if ($ultimoFolio && preg_match('/(\d+)$/', $ultimoFolio, $m)) {
            $consecutivo = ((int) $m[1]) + 1;
        }

        do {
            $candidato = $prefijo . str_pad((string) $consecutivo, 4, '0', STR_PAD_LEFT);
            $consecutivo++;
        } while (self::where('folio', $candidato)->exists());

        return $candidato;
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_ESPERANDO_PAGO        => 'Esperando pago',
            self::ESTADO_COMPROBANTE_SUBIDO    => 'Comprobante subido',
            self::ESTADO_COMPROBANTE_RECHAZADO => 'Comprobante rechazado',
            self::ESTADO_INSCRITO              => 'Inscrito',
            self::ESTADO_DESCARTADO            => 'Descartado',
            default                            => $this->estado,
        };
    }
}
