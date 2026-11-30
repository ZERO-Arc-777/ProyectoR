<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Materia extends Model
{
    public const AREA_TRONCO_COMUN = 'TRONCO_COMUN';
    public const AREA_AMBAS_AREAS = 'AMBAS_AREAS';
    public const AREA_SOCIALES = 'SOCIALES';
    public const AREA_FISICO_MATEMATICO = 'FISICO_MATEMATICO';

    public const AREAS = [
        self::AREA_TRONCO_COMUN      => 'Tronco Común',
        self::AREA_AMBAS_AREAS       => 'Ambas áreas',
        self::AREA_SOCIALES          => 'Sociales',
        self::AREA_FISICO_MATEMATICO => 'Físico-Matemático',
    ];

    public const AREAS_ESPECIALIDAD = [
        self::AREA_AMBAS_AREAS       => 'Ambas áreas (Grupos A y B)',
        self::AREA_SOCIALES          => 'Sociales (Solo Grupo A)',
        self::AREA_FISICO_MATEMATICO => 'Físico-Matemático (Solo Grupo B)',
    ];

    protected $table = 'materias';
    protected $primaryKey = 'id_materia';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'semestre',
        'area',
        'estado',
    ];

    public function docentesAsignados()
    {
        return $this->belongsToMany(Docente::class, 'asignaciones_academicas', 'id_materia', 'id_docente')
            ->withPivot('grupo', 'periodo')
            ->withTimestamps();
    }

    /**
     * Garantiza coherencia entre semestre y área:
     * 1°–4° siempre son TRONCO_COMUN; 5°–6° solo admiten AMBAS_AREAS, SOCIALES o FISICO_MATEMATICO.
     */
    public static function normalizarAreaParaSemestre(int $semestre, ?string $area): string
    {
        if ($semestre <= 4) {
            return self::AREA_TRONCO_COMUN;
        }

        $areaLimpia = strtoupper(trim((string) $area));

        return array_key_exists($areaLimpia, self::AREAS_ESPECIALIDAD)
            ? $areaLimpia
            : self::AREA_AMBAS_AREAS;
    }

    /**
     * Devuelve los grupos permitidos para impartir esta materia.
     */
    public function gruposCompatibles(): array
    {
        if ((int) $this->semestre <= 4) {
            return ['A', 'B'];
        }

        return match ($this->area) {
            self::AREA_SOCIALES          => ['A'],
            self::AREA_FISICO_MATEMATICO => ['B'],
            default                      => ['A', 'B'],
        };
    }

    public function esCompatibleConGrupo(string $grupo): bool
    {
        return in_array(strtoupper(trim($grupo)), $this->gruposCompatibles(), true);
    }

    public static function nombreArea(?string $area): string
    {
        return self::AREAS[$area] ?? 'Tronco Común';
    }

    public function getEtiquetaAreaAttribute(): string
    {
        return self::nombreArea($this->area);
    }
}
