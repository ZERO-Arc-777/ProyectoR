<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumno extends Model
{
    public const AREA_TRONCO_COMUN = 'TRONCO_COMUN';
    public const AREA_SOCIALES = 'SOCIALES';
    public const AREA_FISICO_MATEMATICO = 'FISICO_MATEMATICO';

    public const AREAS = [
        self::AREA_TRONCO_COMUN      => 'Tronco Común',
        self::AREA_SOCIALES          => 'Sociales',
        self::AREA_FISICO_MATEMATICO => 'Físico-Matemático',
    ];

    public const AREAS_ESPECIALIDAD = [
        self::AREA_SOCIALES          => 'Sociales',
        self::AREA_FISICO_MATEMATICO => 'Físico-Matemático',
    ];

    public const MAPA_GRUPO_AREA = [
        'A' => self::AREA_SOCIALES,
        'B' => self::AREA_FISICO_MATEMATICO,
    ];

    protected $table = 'alumnos';
    protected $primaryKey = 'id_alumno';

    protected $fillable = [
        'id_usuario',
        'matricula',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'curp',
        'fecha_nacimiento',
        'correo',
        'telefono',
        'semestre',
        'grupo',
        'area',
        'estado',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function calificaciones()
    {
        return $this->hasMany(Calificacion::class, 'id_alumno', 'id_alumno');
    }

    /**
     * Determina el área correspondiente según semestre y grupo:
     * 1°–4° => TRONCO_COMUN | 5°–6° A => SOCIALES | 5°–6° B => FISICO_MATEMATICO.
     */
    public static function areaPorSemestreYGrupo(int $semestre, string $grupo): string
    {
        if ($semestre <= 4) {
            return self::AREA_TRONCO_COMUN;
        }

        return strtoupper(trim($grupo)) === 'B'
            ? self::AREA_FISICO_MATEMATICO
            : self::AREA_SOCIALES;
    }

    /**
     * Devuelve el grupo asignado para un área de especialidad en 5° y 6°.
     */
    public static function grupoPorArea(string $area): ?string
    {
        return match ($area) {
            self::AREA_SOCIALES          => 'A',
            self::AREA_FISICO_MATEMATICO => 'B',
            default                      => null,
        };
    }

    public static function nombreArea(?string $area): string
    {
        return self::AREAS[$area] ?? 'Tronco Común';
    }

    public function getEtiquetaAreaAttribute(): string
    {
        $areaResuelta = $this->area ?: self::areaPorSemestreYGrupo((int) $this->semestre, (string) $this->grupo);

        return self::nombreArea($areaResuelta);
    }

    public function esDeEspecialidad(): bool
    {
        return (int) $this->semestre >= 5;
    }
}
