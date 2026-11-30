<?php

namespace App\Http\Controllers\Docente;

use App\Models\Configuracion;
use App\Models\Docente;
use App\Models\Horario;
use Illuminate\Support\Facades\Auth;

class HorarioDController
{
    public function index()
    {
        $idUsuario = Auth::user()->id_usuario ?? Auth::id();
        $docente = Docente::where('id_usuario', $idUsuario)->first();
        $periodoActual = trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));

        $mapaHorarios = [];
        $resumenMaterias = collect();
        $totalBloques = 0;

        if ($docente && $periodoActual !== '') {
            $horarios = Horario::with(['asignacion.materia'])
                ->whereHas('asignacion', function ($q) use ($docente, $periodoActual) {
                    $q->where('id_docente', $docente->id_docente)
                        ->where('periodo', $periodoActual);
                })
                ->orderBy('dia_semana')
                ->orderBy('bloque')
                ->get();

            $totalBloques = $horarios->count();

            foreach ($horarios as $horario) {
                $mapaHorarios[$horario->dia_semana . '-' . $horario->bloque] = $horario;
            }

            $resumenMaterias = $horarios
                ->groupBy('id_asignacion')
                ->map(function ($grupoBloques) {
                    $primero = $grupoBloques->first();
                    $materia = $primero->asignacion?->materia;

                    return [
                        'materia'  => $materia?->nombre ?? 'Sin materia',
                        'semestre' => $materia?->semestre ?? '?',
                        'grupo'    => $primero->asignacion?->grupo ?? '?',
                        'horas'    => $grupoBloques->count(),
                    ];
                })
                ->sortBy(['semestre', 'grupo', 'materia'])
                ->values();
        }

        $dias = Horario::DIAS;
        $bloques = Horario::BLOQUES;
        $receso = Horario::RECESO;

        return view('docente.horarios.index', compact(
            'docente',
            'periodoActual',
            'mapaHorarios',
            'resumenMaterias',
            'totalBloques',
            'dias',
            'bloques',
            'receso'
        ));
    }
}
