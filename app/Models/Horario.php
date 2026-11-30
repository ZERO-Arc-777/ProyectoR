<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
    ];

    public const BLOQUES = [
        1 => ['inicio' => '07:00', 'fin' => '07:50', 'etiqueta' => '07:00 - 07:50'],
        2 => ['inicio' => '07:50', 'fin' => '08:40', 'etiqueta' => '07:50 - 08:40'],
        3 => ['inicio' => '08:40', 'fin' => '09:30', 'etiqueta' => '08:40 - 09:30'],
        4 => ['inicio' => '10:00', 'fin' => '10:50', 'etiqueta' => '10:00 - 10:50'],
        5 => ['inicio' => '10:50', 'fin' => '11:40', 'etiqueta' => '10:50 - 11:40'],
        6 => ['inicio' => '11:40', 'fin' => '12:30', 'etiqueta' => '11:40 - 12:30'],
        7 => ['inicio' => '12:30', 'fin' => '13:20', 'etiqueta' => '12:30 - 13:20'],
        8 => ['inicio' => '13:20', 'fin' => '14:10', 'etiqueta' => '13:20 - 14:10'],
    ];

    public const RECESO = [
        'despues_de_bloque' => 3,
        'inicio'            => '09:30',
        'fin'               => '10:00',
        'etiqueta'          => '09:30 - 10:00',
    ];

    protected $table = 'horarios';
    protected $primaryKey = 'id_horario';

    protected $fillable = [
        'id_asignacion',
        'dia_semana',
        'bloque',
        'hora_inicio',
        'hora_fin',
        'aula',
    ];

    protected $casts = [
        'id_asignacion' => 'integer',
        'dia_semana'    => 'integer',
        'bloque'        => 'integer',
    ];

    public function asignacion()
    {
        // Si tu modelo de asignaciones tiene otro nombre de clase, ajústalo aquí
        return $this->belongsTo(AsignacionAcademica::class, 'id_asignacion', 'id_asignacion');
    }

    public static function datosBloque(int $bloque): ?array
    {
        return self::BLOQUES[$bloque] ?? null;
    }

    public function nombreDia(): string
    {
        return self::DIAS[$this->dia_semana] ?? 'N/D';
    }

    public function etiquetaBloque(): string
    {
        return self::BLOQUES[$this->bloque]['etiqueta']
            ?? (substr((string) $this->hora_inicio, 0, 5) . ' - ' . substr((string) $this->hora_fin, 0, 5));
    }
}
